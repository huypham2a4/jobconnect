<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationStatus;
use App\Http\Requests\Employer\InviteInterviewRequest;
use App\Http\Requests\Employer\JobPostRequest;
use App\Http\Requests\Employer\UpdateApplicationStatusRequest;
use App\Http\Requests\Employer\UpdateCompanyRequest;
use App\Models\Application;
use App\Models\Category;
use App\Models\Company;
use App\Models\Interview;
use App\Models\JobPost;
use App\Models\Location;
use App\Models\Skill;
use App\Models\UserNotification;
use App\Services\JobMatchingService;
use Carbon\Carbon;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployerController extends Controller
{
    /**
     * Công ty của nhà tuyển dụng đang đăng nhập.
     * Chưa có hồ sơ doanh nghiệp thì chuyển sang trang nhập thông tin (không tự tạo dữ liệu trong request GET).
     */
    protected function getEmployerCompany(): Company
    {
        $company = Auth::user()->company;

        if (! $company) {
            throw new HttpResponseException(
                redirect()->route('employer.company')->with('error', 'Vui lòng nhập thông tin doanh nghiệp trước khi sử dụng chức năng này.')
            );
        }

        return $company;
    }

    /**
     * Tin tuyển dụng thuộc công ty mình (tin công ty khác trả về 404 qua JobPostPolicy).
     */
    protected function findOwnedJob(int|string $id): JobPost
    {
        $job = JobPost::with('company')->findOrFail($id);
        Gate::authorize('manage', $job);

        return $job;
    }

    /**
     * Dashboard tổng quan Nhà tuyển dụng
     */
    public function dashboard(): View
    {
        $company = $this->getEmployerCompany();

        $jobIds = JobPost::where('company_id', $company->id)->pluck('id');

        $stats = [
            'total_jobs' => $jobIds->count(),
            'active_jobs' => JobPost::where('company_id', $company->id)->active()->count(),
            'pending_jobs' => JobPost::where('company_id', $company->id)->where('status', 'pending')->count(),
            'total_applications' => Application::whereIn('job_post_id', $jobIds)->count(),
            'interviews_scheduled' => Interview::where('status', 'scheduled')->whereHas('application', function ($q) use ($jobIds) {
                $q->whereIn('job_post_id', $jobIds);
            })->count(),
        ];

        $recentJobs = JobPost::where('company_id', $company->id)
            ->withCount('applications')
            ->latest()
            ->take(5)
            ->get();

        $recentApplications = Application::whereIn('job_post_id', $jobIds)
            ->with(['jobPost', 'user', 'cv', 'interview'])
            ->latest()
            ->take(5)
            ->get();

        return view('employer.dashboard', compact('company', 'stats', 'recentJobs', 'recentApplications'));
    }

    /**
     * Danh sách tin tuyển dụng của công ty
     */
    public function jobs(): View
    {
        $company = $this->getEmployerCompany();
        $jobs = JobPost::where('company_id', $company->id)
            ->with(['category', 'location'])
            ->withCount('applications')
            ->latest()
            ->paginate(10);

        return view('employer.jobs.index', compact('company', 'jobs'));
    }

    /**
     * Form tạo tin tuyển dụng mới
     */
    public function createJob(): View
    {
        $company = $this->getEmployerCompany();
        $categories = Category::all();
        $locations = Location::orderedForSelect();
        $skills = Skill::all();

        return view('employer.jobs.create', compact('company', 'categories', 'locations', 'skills'));
    }

    /**
     * Lưu tin tuyển dụng mới (luôn ở trạng thái chờ Admin duyệt)
     */
    public function storeJob(JobPostRequest $request): RedirectResponse
    {
        $company = $this->getEmployerCompany();
        $attributes = $request->jobAttributes();

        $job = JobPost::create([
            ...$attributes,
            'company_id' => $company->id,
            'slug' => $this->uniqueSlug(JobPost::class, $attributes['title'], null, 'tin-tuyen-dung'),
            'status' => 'pending',
            'is_featured' => false,
        ]);

        $job->skills()->sync($request->validated('skills', []));

        $message = $company->is_verified
            ? 'Đã gửi tin tuyển dụng. Tin sẽ hiển thị sau khi Admin phê duyệt.'
            : 'Đã gửi tin tuyển dụng. Lưu ý: doanh nghiệp chưa được xác thực nên tin chỉ được duyệt sau khi bạn cập nhật mã số thuế và Admin xác thực doanh nghiệp.';

        return redirect()->route('employer.jobs.index')->with('success', $message);
    }

    /**
     * Form chỉnh sửa tin tuyển dụng
     */
    public function editJob(int $id): View
    {
        $company = $this->getEmployerCompany();
        $job = $this->findOwnedJob($id);
        $categories = Category::all();
        $locations = Location::orderedForSelect();
        $skills = Skill::all();
        $jobSkillIds = $job->skills->pluck('id')->toArray();
        $coreFieldsLocked = $job->hasActiveApplicants();

        return view('employer.jobs.edit', compact('company', 'job', 'categories', 'locations', 'skills', 'jobSkillIds', 'coreFieldsLocked'));
    }

    /**
     * Cập nhật tin tuyển dụng.
     * Tin đã có người nộp hồ sơ thì các trường cốt lõi bị khóa (JobPostRequest tự giữ nguyên giá trị cũ).
     */
    public function updateJob(JobPostRequest $request, int $id): RedirectResponse
    {
        $job = $request->jobPost();
        $coreFieldsLocked = $job->hasActiveApplicants();

        DB::transaction(function () use ($job, $request): void {
            $job->update([
                ...$request->jobAttributes(),
                'status' => 'pending',
                'rejection_note' => null,
            ]);

            $job->skills()->sync($request->validated('skills', []));
        });

        if ($coreFieldsLocked) {
            $job->applications()->whereIn('status', ApplicationStatus::activeValues())->pluck('user_id')->unique()
                ->each(fn (int $userId) => UserNotification::notifyUser(
                    $userId,
                    'job_updated',
                    'Tin bạn ứng tuyển vừa được cập nhật',
                    "Nhà tuyển dụng đã cập nhật nội dung tin \"{$job->title}\" (mô tả, yêu cầu hoặc quyền lợi). Hãy xem lại khi tin được duyệt.",
                    route('candidate.applications')
                ));
        }

        return redirect()->route('employer.jobs.index')->with('success', 'Đã cập nhật và gửi tin để Admin duyệt lại.');
    }

    /**
     * Đóng hoặc Mở lại tin tuyển dụng
     */
    public function toggleJobStatus(int $id): RedirectResponse
    {
        $job = $this->findOwnedJob($id);

        if (! in_array($job->status, ['approved', 'closed'], true)) {
            return back()->with('error', 'Tin chưa được phê duyệt. Bạn có thể chỉnh sửa và gửi Admin duyệt lại.');
        }
        if ($job->status === 'closed' && $job->is_expired) {
            return back()->with('error', 'Tin đã quá hạn nộp hồ sơ. Hãy bấm Gia hạn trước, sau đó mới mở lại tin.');
        }

        $newStatus = $job->status === 'closed' ? 'pending' : 'closed';
        $job->update(['status' => $newStatus]);

        $msg = $newStatus === 'closed' ? 'Đã đóng tin tuyển dụng.' : 'Đã gửi yêu cầu mở lại. Vui lòng chờ Admin duyệt.';

        return back()->with('success', $msg);
    }

    /**
     * Gia hạn tin tuyển dụng (kéo dài thời gian hiển thị thêm số ngày quy định)
     */
    public function renewJob(Request $request, int $id): RedirectResponse
    {
        $job = $this->findOwnedJob($id);

        $validated = $request->validate(['extend_days' => ['sometimes', 'integer', 'min:1', 'max:'.JobPost::MAX_OPEN_DAYS]]);
        $days = (int) ($validated['extend_days'] ?? 30);
        $currentDeadline = Carbon::parse($job->deadline)->startOfDay();
        $baseDate = $currentDeadline->gte(Carbon::today()) ? $currentDeadline : Carbon::today();
        // Cùng giới hạn với lúc tạo tin: hạn nộp không vượt quá MAX_OPEN_DAYS ngày tính từ hôm nay.
        $newDeadline = $baseDate->copy()->addDays($days)->min(JobPost::maxDeadline());

        if ($newDeadline->lte($currentDeadline)) {
            return back()->with('error', 'Tin đã ở hạn nộp tối đa ('.JobPost::MAX_OPEN_DAYS.' ngày kể từ hôm nay). Hãy gia hạn khi tin gần hết hạn.');
        }

        $job->update([
            'deadline' => $newDeadline->toDateString(),
        ]);

        return back()->with('success', "Đã gia hạn tin tuyển dụng '{$job->title}' đến ngày {$newDeadline->format('d/m/Y')}.");
    }

    /**
     * Xóa tin tuyển dụng (chỉ cho phép khi tin chưa có hồ sơ ứng tuyển)
     */
    public function destroyJob(int $id): RedirectResponse
    {
        $job = $this->findOwnedJob($id);

        if ($job->applications()->exists()) {
            return back()->with('error', 'Không thể xóa tin đã có ứng viên nộp hồ sơ. Bạn có thể đóng tin để ngừng nhận hồ sơ.');
        }

        DB::transaction(function () use ($job): void {
            $job->skills()->detach();
            $job->delete();
        });

        return redirect()->route('employer.jobs.index')->with('success', 'Đã xóa tin tuyển dụng thành công.');
    }

    /**
     * Danh sách ứng viên đã nộp hồ sơ
     */
    public function applications(Request $request, JobMatchingService $matcher, $job_id = null): View
    {
        $company = $this->getEmployerCompany();
        $jobIds = JobPost::where('company_id', $company->id)->pluck('id');

        $job_id = $job_id ?: ($request->filled('job_id') ? $request->integer('job_id') : null);

        $query = Application::whereIn('job_post_id', $jobIds)->with(['jobPost.skills', 'user.skills', 'cv', 'interview']);

        if ($job_id) {
            $query->where('job_post_id', $job_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        $applications = $query->latest()->paginate(12)->withQueryString();
        $applications->getCollection()->transform(function (Application $app) use ($matcher) {
            $app->setAttribute('match_analysis', $matcher->analyze($app->user, $app->jobPost, $app->cv));

            return $app;
        });

        $companyJobs = JobPost::where('company_id', $company->id)->get();

        return view('employer.applications.index', compact('company', 'applications', 'companyJobs', 'job_id'));
    }

    /**
     * Xuất danh sách ứng viên ra CSV (tôn trọng quy tắc ẩn thông tin liên hệ)
     */
    public function exportApplications(Request $request, JobMatchingService $matcher): StreamedResponse
    {
        $company = $this->getEmployerCompany();
        $jobIds = JobPost::where('company_id', $company->id)->pluck('id');

        $query = Application::whereIn('job_post_id', $jobIds)
            ->with(['jobPost.skills', 'user.skills', 'cv', 'interview'])
            ->latest();

        if ($request->filled('job_id')) {
            $query->where('job_post_id', $request->integer('job_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        $applications = $query->get();
        $filename = 'ung-vien-'.$company->slug.'-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($applications, $matcher): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Ứng viên',
                'Vị trí ứng tuyển',
                'Độ phù hợp kỹ năng',
                'Trạng thái',
                'Email',
                'Số điện thoại',
                'Ngày nộp',
                'Lịch phỏng vấn',
            ]);

            foreach ($applications as $app) {
                $match = $matcher->analyze($app->user, $app->jobPost, $app->cv);
                $matchText = $match['score'] === null ? 'Tin không yêu cầu kỹ năng' : $match['score'].'%';
                $email = $app->isContactVisible() ? $app->user->email : Str::mask($app->user->email, '*', 3, 6);
                $phone = $app->isContactVisible() ? ($app->user->phone ?? '') : 'Ẩn (Chờ duyệt)';
                $interviewText = $app->interview?->interview_date?->format('H:i d/m/Y') ?? '';

                fputcsv($handle, [
                    $app->user->name,
                    $app->jobPost->title,
                    $matchText,
                    $app->status_label,
                    $email,
                    $phone,
                    $app->applied_at?->format('d/m/Y H:i') ?? '',
                    $interviewText,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Cập nhật trạng thái ứng viên.
     * Khi hồ sơ rời trạng thái "Đã nộp", SĐT và Email ứng viên được mở khóa để nhà tuyển dụng liên hệ.
     */
    public function updateApplicationStatus(UpdateApplicationStatusRequest $request, int $id): RedirectResponse
    {
        $application = $request->application();
        $newStatus = $request->newStatus();

        if ($application->statusEnum() === ApplicationStatus::Withdrawn) {
            return back()->with('error', 'Ứng viên đã rút hồ sơ này.');
        }

        if ($newStatus === $application->statusEnum()) {
            return back()->with('success', 'Trạng thái hồ sơ không thay đổi.');
        }

        // "Mời phỏng vấn" phải đi kèm lịch cụ thể để ứng viên biết thời gian, địa điểm.
        if ($newStatus === ApplicationStatus::Interview) {
            return back()->with('error', 'Hãy dùng nút "Lên lịch phỏng vấn" để mời ứng viên kèm thời gian và địa điểm.');
        }

        // Hồ sơ chỉ đi tiếp theo quy trình; đã có kết quả thì không đổi nữa.
        if (! $application->canTransitionTo($newStatus->value)) {
            return back()->with('error', $application->isFinal()
                ? 'Hồ sơ đã có kết quả ('.$application->status_label.'), không thể thay đổi.'
                : 'Không thể đưa hồ sơ quay lại bước trước ('.$application->status_label.').');
        }

        DB::transaction(function () use ($application, $newStatus): void {
            $application->update(['status' => $newStatus->value]);

            // Có kết quả thì lịch phỏng vấn đang chờ cũng kết thúc theo.
            $interviewStatus = match ($newStatus) {
                ApplicationStatus::Rejected => 'cancelled',
                ApplicationStatus::Accepted => 'completed',
                default => null,
            };
            if ($interviewStatus) {
                $application->interview()->where('status', 'scheduled')->update(['status' => $interviewStatus]);
            }
        });

        UserNotification::notifyUser(
            $application->user_id,
            'application_status',
            'Cập nhật trạng thái hồ sơ',
            "Hồ sơ vị trí \"{$application->jobPost->title}\" vừa chuyển sang trạng thái: {$application->status_label}.",
            route('candidate.applications')
        );

        return back()->with('success', 'Đã cập nhật trạng thái hồ sơ ứng viên thành: '.$application->status_label);
    }

    /**
     * Gửi lời mời phỏng vấn (hoặc đổi lịch) cho ứng viên
     */
    public function inviteInterview(InviteInterviewRequest $request, int $id): RedirectResponse
    {
        // Quyền, chủ sở hữu và trạng thái hồ sơ đã được InviteInterviewRequest kiểm tra.
        $application = $request->application();
        $validated = $request->validated();

        DB::transaction(function () use ($application, $validated): void {
            Interview::updateOrCreate(
                ['application_id' => $application->id],
                [
                    'interview_date' => $validated['interview_date'],
                    'interview_type' => $validated['interview_type'],
                    'location_or_link' => $validated['location_or_link'],
                    'note' => $validated['note'] ?? null,
                    'status' => 'scheduled',
                    // Lịch mới/đổi lịch thì ứng viên cần xác nhận lại.
                    'candidate_response' => null,
                    'candidate_note' => null,
                    'responded_at' => null,
                ]
            );

            $application->update(['status' => ApplicationStatus::Interview->value]);
        });

        $dateText = Carbon::parse($validated['interview_date'])->format('H:i, d/m/Y');
        UserNotification::notifyUser(
            $application->user_id,
            'interview_invited',
            'Lời mời phỏng vấn mới',
            "Bạn được mời phỏng vấn vị trí \"{$application->jobPost->title}\" lúc {$dateText} ({$validated['location_or_link']}).",
            route('candidate.applications')
        );

        return back()->with('success', 'Đã gửi lời mời phỏng vấn thành công cho ứng viên!');
    }

    /**
     * Trang chỉnh sửa thông tin doanh nghiệp (chưa có thì hiện form trống để nhập lần đầu)
     */
    public function companyEdit(): View
    {
        $company = Auth::user()->company ?? new Company;

        return view('employer.company', compact('company'));
    }

    /**
     * Lưu cập nhật thông tin doanh nghiệp
     */
    public function companyUpdate(UpdateCompanyRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $company = Auth::user()->company;

        if (! $company) {
            $company = Company::create([
                ...$validated,
                'user_id' => Auth::id(),
                'slug' => $this->uniqueSlug(Company::class, $validated['name'], null, 'cong-ty'),
                'is_verified' => false,
            ]);
            Auth::user()->setRelation('company', $company);

            return redirect()->route('employer.dashboard')->with('success', 'Đã tạo hồ sơ doanh nghiệp. Hãy chờ Admin xác thực để tin tuyển dụng được duyệt.');
        }

        // Đổi tên hoặc mã số thuế sau khi đã xác thực thì phải xác thực lại (chống xác thực xong rồi đổi thành tên công ty khác).
        $needsReverify = $company->is_verified
            && ($validated['name'] !== $company->name || ($validated['tax_code'] ?? null) !== $company->tax_code);
        if ($needsReverify) {
            $validated['is_verified'] = false;
        }

        $company->update($validated);

        return back()->with('success', $needsReverify
            ? 'Đã cập nhật. Do đổi tên hoặc mã số thuế, doanh nghiệp cần Admin xác thực lại; trong thời gian chờ, tin tuyển dụng tạm ẩn.'
            : 'Cập nhật thông tin công ty thành công!');
    }
}

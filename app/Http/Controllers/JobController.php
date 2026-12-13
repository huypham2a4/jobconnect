<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Category;
use App\Models\Cv;
use App\Models\JobPost;
use App\Models\Location;
use App\Models\Skill;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\CvSkillExtractor;
use App\Services\JobMatchingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class JobController extends Controller
{
    /**
     * Danh sách việc làm có lọc, tìm kiếm và phân trang
     */
    public function index(Request $request)
    {
        $query = JobPost::with(['company.user', 'category', 'location', 'skills'])->active();

        // 1. Tìm theo từ khóa
        if ($request->filled('q')) {
            $keyword = trim($request->q);
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', "%{$keyword}%")
                    ->orWhere('description', 'like', "%{$keyword}%")
                    ->orWhere('requirements', 'like', "%{$keyword}%")
                    ->orWhereHas('company', function ($c) use ($keyword) {
                        $c->where('name', 'like', "%{$keyword}%");
                    })
                    ->orWhereHas('skills', function ($s) use ($keyword) {
                        $s->where('name', 'like', "%{$keyword}%");
                    });
            });
        }

        // 2. Lọc theo Ngành nghề
        if ($request->filled('category')) {
            $catSlug = $request->category;
            $query->whereHas('category', function ($q) use ($catSlug) {
                $q->where('slug', $catSlug);
            });
        }

        // 3. Lọc theo Địa điểm
        if ($request->filled('location')) {
            $locSlug = $request->location;
            $query->whereHas('location', function ($q) use ($locSlug) {
                $q->where('slug', $locSlug);
            });
        }

        // 4. Lọc theo Hình thức (toàn thời gian, bán thời gian, thực tập) và Mô hình làm việc (văn phòng, từ xa, kết hợp).
        // Liên kết cũ ?type=remote|hybrid vẫn dùng được: tự hiểu là lọc theo mô hình làm việc.
        $type = $request->string('type')->toString();
        $workMode = $request->string('work_mode')->toString();
        if (isset(JobPost::WORK_MODES[$type])) {
            $workMode = $workMode ?: $type;
            $type = '';
        }
        if (isset(JobPost::TYPES[$type])) {
            $query->where('type', $type);
        }
        if (isset(JobPost::WORK_MODES[$workMode])) {
            $query->where('work_mode', $workMode);
        }

        // 4b. Lọc theo Kinh nghiệm
        if ($request->filled('experience_level')) {
            $query->where('experience_level', $request->experience_level);
        }

        // 5. Lọc theo Mức lương (hỗ trợ giao thoa khoảng lương min - max)
        if ($request->filled('salary_range')) {
            switch ($request->salary_range) {
                case 'under_15':
                    $query->where('salary_negotiable', false)
                        ->whereRaw('COALESCE(salary_min, salary_max) <= ?', [15000000]);
                    break;
                case '15_25':
                    $query->where('salary_negotiable', false)
                        ->whereRaw('COALESCE(salary_max, salary_min) >= ?', [15000000])
                        ->whereRaw('COALESCE(salary_min, salary_max) <= ?', [25000000]);
                    break;
                case '25_40':
                    $query->where('salary_negotiable', false)
                        ->whereRaw('COALESCE(salary_max, salary_min) >= ?', [25000000])
                        ->whereRaw('COALESCE(salary_min, salary_max) <= ?', [40000000]);
                    break;
                case 'above_40':
                    $query->where('salary_negotiable', false)
                        ->whereRaw('COALESCE(salary_max, salary_min) >= ?', [40000000]);
                    break;
                case 'negotiable':
                    $query->where('salary_negotiable', true);
                    break;
            }
        }

        // Sắp xếp
        $sort = $request->get('sort', 'latest');
        if ($sort === 'salary_high') {
            // Tin "Từ X triệu" chỉ có salary_min vẫn được xếp đúng; tin thỏa thuận xuống cuối.
            $query->orderByRaw('CASE WHEN salary_negotiable = 1 OR COALESCE(salary_max, salary_min) IS NULL THEN 1 ELSE 0 END')
                ->orderByRaw('COALESCE(salary_max, salary_min) DESC');
        } elseif ($sort === 'deadline') {
            $query->orderBy('deadline', 'asc');
        } else {
            // Tin được Admin gắn "Nổi bật" lên đầu, sau đó tới tin mới nhất.
            $query->orderByDesc('is_featured')->latest();
        }

        $jobs = $query->paginate(9)->withQueryString();
        $categories = Category::withCount(['jobPosts' => function ($q) {
            $q->active();
        }])->get();
        $locations = Location::orderedForSelect();
        $skills = Skill::all();

        return view('jobs.index', compact('jobs', 'categories', 'locations', 'skills'));
    }

    /**
     * Chi tiết tin tuyển dụng
     */
    public function show(Request $request, $id, JobMatchingService $matcher)
    {
        $job = JobPost::with(['company.user', 'category', 'location', 'skills'])->findOrFail($id);

        $isPreviewer = Auth::check() && (Auth::user()->isAdmin() || $job->company?->user_id === Auth::id());
        $isPublic = $job->isPubliclyVisible();

        if (! $isPublic) {
            abort_unless($isPreviewer, 404);
        }

        // Mỗi phiên truy cập chỉ tính 1 lượt xem cho 1 tin (F5 không bơm số); không tính Admin/chủ tin xem trước.
        $viewedJobs = $request->session()->get('viewed_jobs', []);
        if ($isPublic && ! $isPreviewer && ! in_array($job->id, $viewedJobs, true)) {
            $job->increment('views_count');
            $request->session()->put('viewed_jobs', [...$viewedJobs, $job->id]);
        }

        // Việc làm liên quan cùng ngành nghề
        $relatedJobs = JobPost::with(['company.user', 'location'])
            ->active()
            ->where('id', '!=', $job->id)
            ->where('category_id', $job->category_id)
            ->take(3)
            ->get();

        // Kiểm tra xem ứng viên đã ứng tuyển chưa + Phân tích độ phù hợp kỹ năng
        $hasApplied = false;
        $submissionCount = 0;
        $userCvs = collect();
        $matchAnalysis = null;
        if (Auth::check() && Auth::user()->isCandidate()) {
            $previous = Application::where('job_post_id', $job->id)->where('user_id', Auth::id())->get();
            $hasApplied = $previous->contains(fn (Application $app): bool => $app->statusEnum() !== ApplicationStatus::Withdrawn);
            $submissionCount = $previous->count();
            $userCvs = Cv::where('user_id', Auth::id())->get();
            // Ứng viên đang xem tin: tính theo kỹ năng hồ sơ + kỹ năng đọc được từ CV mặc định.
            $matchAnalysis = $matcher->analyze(Auth::user(), $job, Auth::user()->primaryCv);
        }
        $maxSubmissions = Application::MAX_SUBMISSIONS_PER_JOB;

        return view('jobs.show', compact('job', 'relatedJobs', 'hasApplied', 'submissionCount', 'maxSubmissions', 'isPublic', 'userCvs', 'matchAnalysis'));
    }

    /**
     * Ứng tuyển vào công việc
     */
    public function apply(Request $request, $id, CvSkillExtractor $cvSkills)
    {
        // Middleware role:candidate đã chặn khách và tài khoản không phải ứng viên.
        $user = Auth::user();
        $job = JobPost::active()->findOrFail($id);

        if ($error = $this->applyBlockedReason($job->id, $user->id)) {
            return back()->with('error', $error);
        }

        $request->validate([
            'cv_option' => ['required', 'in:existing,new'],
            'cover_letter' => ['nullable', 'string', 'max:2000'],
            'existing_cv_id' => ['required_if:cv_option,existing', 'nullable', Rule::exists('cvs', 'id')->where('user_id', $user->id)],
            'cv_file' => ['required_if:cv_option,new', 'nullable', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
        ], [
            'existing_cv_id.required_if' => 'Vui lòng chọn một CV đã có trong tài khoản.',
            'cv_file.required_if' => 'Vui lòng tải lên tệp CV (PDF hoặc Word).',
            'cv_file.mimes' => 'Tệp CV phải có định dạng .pdf, .doc hoặc .docx.',
            'cv_file.max' => 'Dung lượng tệp CV không được vượt quá 5MB.',
        ]);

        return DB::transaction(function () use ($request, $user, $job, $cvSkills) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if ($error = $this->applyBlockedReason($job->id, $user->id)) {
                return back()->with('error', $error);
            }
            $cvId = null;

            if ($request->cv_option === 'existing') {
                $cvId = $request->existing_cv_id;
            } else {
                // Tải lên CV mới
                $file = $request->file('cv_file');
                $filename = 'cv_'.$user->id.'_'.Str::uuid().'.'.$file->extension();
                $path = $file->storeAs('cvs', $filename, Cv::DISK);

                $cv = Cv::create([
                    'user_id' => $user->id,
                    'title' => $file->getClientOriginalName(),
                    'file_path' => $path,
                    'file_type' => $file->extension(),
                    'is_primary' => ! Cv::where('user_id', $user->id)->exists(),
                ]);

                $cvSkills->scan($cv);
                $cvId = $cv->id;
            }

            Application::create([
                'job_post_id' => $job->id,
                'user_id' => $user->id,
                'cv_id' => $cvId,
                'cover_letter' => $request->cover_letter,
                'status' => ApplicationStatus::Submitted->value,
                'applied_at' => Carbon::now(),
            ]);

            $job->loadMissing('company');
            UserNotification::notifyUser(
                $job->company?->user_id,
                'application_submitted',
                'Có hồ sơ ứng tuyển mới',
                "{$user->name} vừa nộp hồ sơ vào vị trí \"{$job->title}\".",
                route('employer.applications', ['job_id' => $job->id])
            );

            return back()->with('success', 'Chúc mừng! Hồ sơ của bạn đã được gửi thành công đến nhà tuyển dụng.');
        });
    }

    /**
     * Quy tắc nộp hồ sơ: mỗi tin chỉ có 1 hồ sơ còn hiệu lực; rút hồ sơ thì được nộp lại,
     * nhưng tổng số lần nộp cho một tin không vượt quá giới hạn (chống nộp/rút liên tục).
     */
    protected function applyBlockedReason(int $jobId, int $userId): ?string
    {
        $previous = Application::where('job_post_id', $jobId)->where('user_id', $userId)->get();

        if ($previous->contains(fn (Application $app): bool => $app->statusEnum() !== ApplicationStatus::Withdrawn)) {
            return 'Bạn đã có hồ sơ đang được xét cho vị trí này. Muốn đổi CV, hãy rút hồ sơ (khi nhà tuyển dụng chưa xem) rồi nộp lại.';
        }

        if ($previous->count() >= Application::MAX_SUBMISSIONS_PER_JOB) {
            return 'Bạn đã dùng hết '.Application::MAX_SUBMISSIONS_PER_JOB.' lượt nộp hồ sơ cho tin tuyển dụng này.';
        }

        return null;
    }
}

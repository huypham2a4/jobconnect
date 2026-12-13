<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationStatus;
use App\Http\Requests\Candidate\StoreCvRequest;
use App\Models\Application;
use App\Models\Cv;
use App\Models\Skill;
use App\Models\UserNotification;
use App\Services\CvPhotoService;
use App\Services\CvSkillExtractor;
use App\Services\JobMatchingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CandidateController extends Controller
{
    /**
     * Dashboard tổng quan của Ứng viên
     */
    public function dashboard(JobMatchingService $matcher)
    {
        $user = Auth::user();
        $applications = Application::with(['jobPost.company', 'interview'])
            ->where('user_id', $user->id)
            ->latest()
            ->take(5)
            ->get();

        $stats = [
            'total_applications' => Application::where('user_id', $user->id)->count(),
            'interview_invites' => Application::where('user_id', $user->id)->where('status', ApplicationStatus::Interview->value)->count(),
            'accepted_count' => Application::where('user_id', $user->id)->where('status', ApplicationStatus::Accepted->value)->count(),
            'cv_count' => Cv::where('user_id', $user->id)->count(),
        ];

        $userSkills = $user->skills;
        $primaryCv = $user->primaryCv;
        $recommendedJobs = $matcher->recommendForCandidate($user, 4);

        return view('candidate.dashboard', compact('user', 'applications', 'stats', 'userSkills', 'primaryCv', 'recommendedJobs'));
    }

    /**
     * Danh sách lịch sử nộp hồ sơ
     */
    public function applications()
    {
        $user = Auth::user();
        $applications = Application::with(['jobPost.company', 'jobPost.location', 'interview', 'cv'])
            ->where('user_id', $user->id)
            ->latest()
            ->paginate(10);

        return view('candidate.applications', compact('applications'));
    }

    /**
     * Rút hồ sơ ứng tuyển
     * Quy tắc nghiệp vụ: Chỉ được rút khi hồ sơ ở trạng thái 'submitted' (chưa được NTD duyệt)
     */
    public function withdraw($id)
    {
        $application = Application::findOrFail($id);
        Gate::authorize('own', $application);

        if (! $application->canWithdraw()) {
            return back()->with('error', 'Không thể rút hồ sơ: Nhà tuyển dụng đã tiếp nhận xử lý hồ sơ này.');
        }

        $application->update([
            'status' => ApplicationStatus::Withdrawn->value,
        ]);

        return back()->with('success', 'Đã rút hồ sơ ứng tuyển thành công.');
    }

    /**
     * Ứng viên phản hồi lịch phỏng vấn: xác nhận tham gia, xin đổi lịch (bắt buộc lý do)
     * hoặc từ chối phỏng vấn (hủy lịch và rút hồ sơ khỏi vị trí, không hoàn tác).
     */
    public function respondInterview(Request $request, $id)
    {
        $application = Application::with(['interview', 'jobPost.company'])->findOrFail($id);
        Gate::authorize('own', $application);
        $interview = $application->interview;

        if ($application->statusEnum() !== ApplicationStatus::Interview || ! $interview || ! $interview->canBeAnsweredByCandidate()) {
            return back()->with('error', 'Lịch phỏng vấn này không còn hiệu lực để phản hồi.');
        }

        $validated = $request->validate([
            'response' => ['required', 'in:confirmed,reschedule,declined'],
            'candidate_note' => ['nullable', 'required_if:response,reschedule', 'string', 'max:500'],
        ], [
            'candidate_note.required_if' => 'Vui lòng cho nhà tuyển dụng biết lý do hoặc thời gian bạn có thể tham gia.',
        ]);

        $response = $validated['response'];
        $note = $validated['candidate_note'] ?? null;

        DB::transaction(function () use ($interview, $application, $response, $note): void {
            $interview->update([
                'candidate_response' => $response,
                'candidate_note' => $note,
                'responded_at' => now(),
                // Từ chối phỏng vấn = rút khỏi vị trí: hủy lịch và đóng hồ sơ.
                'status' => $response === 'declined' ? 'cancelled' : $interview->status,
            ]);

            if ($response === 'declined') {
                $application->update(['status' => ApplicationStatus::Withdrawn->value]);
            }
        });

        $candidateName = Auth::user()->name;
        $jobTitle = $application->jobPost->title;
        [$title, $message, $flash] = match ($response) {
            'confirmed' => [
                'Ứng viên xác nhận lịch phỏng vấn',
                "{$candidateName} sẽ tham gia buổi phỏng vấn vị trí \"{$jobTitle}\".",
                'Đã xác nhận tham gia phỏng vấn. Chúc bạn phỏng vấn thành công!',
            ],
            'reschedule' => [
                'Ứng viên xin đổi lịch phỏng vấn',
                "{$candidateName} xin đổi lịch phỏng vấn vị trí \"{$jobTitle}\". Lý do: {$note}",
                'Đã báo nhà tuyển dụng. Họ có thể đổi lịch phỏng vấn khác cho bạn.',
            ],
            default => [
                'Ứng viên từ chối phỏng vấn',
                "{$candidateName} từ chối phỏng vấn và rút hồ sơ vị trí \"{$jobTitle}\".".($note ? " Lý do: {$note}" : ''),
                'Đã từ chối phỏng vấn. Hồ sơ của bạn cho vị trí này đã được rút.',
            ],
        };

        UserNotification::notifyUser(
            $application->jobPost->company?->user_id,
            'interview_response',
            $title,
            $message,
            route('employer.applications', ['job_id' => $application->job_post_id])
        );

        return back()->with('success', $flash);
    }

    /**
     * Quản lý CV
     */
    public function cvs(CvSkillExtractor $cvSkills)
    {
        $user = Auth::user();
        $cvs = Cv::where('user_id', $user->id)->latest()->get();

        // Kỹ năng đọc được từ nội dung từng CV (CV cũ chưa quét sẽ được quét một lần rồi lưu lại).
        $allSkills = Skill::orderBy('name')->get()->keyBy('id');
        $detectedSkills = $cvs->mapWithKeys(fn (Cv $cv) => [
            $cv->id => collect($cvSkills->skillIdsFor($cv))->map(fn (int $id) => $allSkills->get($id))->filter()->sortBy('name')->values(),
        ]);
        $profileSkillIds = $user->skills()->pluck('skills.id')->all();

        return view('candidate.cvs', compact('cvs', 'detectedSkills', 'profileSkillIds'));
    }

    /**
     * Tải lên CV mới
     */
    public function storeCv(StoreCvRequest $request, CvSkillExtractor $cvSkills)
    {
        $file = $request->file('cv_file');
        $filename = 'cv_'.Auth::id().'_'.Str::uuid().'.'.$file->extension();
        $path = $file->storeAs('cvs', $filename, Cv::DISK);

        $isFirst = ! Cv::where('user_id', Auth::id())->exists();

        $cv = Cv::create([
            'user_id' => Auth::id(),
            'title' => $request->title,
            'file_path' => $path,
            'file_type' => $file->extension(),
            'is_primary' => $isFirst,
        ]);

        // Đọc nội dung CV (kể cả CV xuất từ TopCV, Canva...) để tìm kỹ năng.
        $found = count($cvSkills->scan($cv));

        return back()->with('success', $found > 0
            ? "Tải lên CV mới thành công! Hệ thống đọc được {$found} kỹ năng trong CV."
            : 'Tải lên CV mới thành công! Chưa tìm thấy kỹ năng nào trong nội dung CV (CV dạng ảnh scan sẽ không đọc được chữ).');
    }

    /**
     * Chỉnh sửa tên hồ sơ CV
     */
    public function updateCv(Request $request, $id)
    {
        $cv = Cv::findOrFail($id);
        Gate::authorize('manage', $cv);

        $request->validate([
            'title' => ['required', 'string', 'max:255'],
        ], [
            'title.required' => 'Vui lòng nhập tên hồ sơ CV.',
        ]);

        $cv->update([
            'title' => $request->title,
        ]);

        return back()->with('success', 'Đã cập nhật tiêu đề CV thành công.');
    }

    /**
     * Xóa CV
     */
    public function deleteCv($id, CvPhotoService $photos)
    {
        $cv = Cv::findOrFail($id);
        Gate::authorize('manage', $cv);

        if ($cv->applications()->exists()) {
            return back()->with('error', 'CV đang gắn với hồ sơ ứng tuyển. Hãy giữ lại để nhà tuyển dụng xem.');
        }

        if ($cv->file_path && Storage::disk(Cv::DISK)->exists($cv->file_path)) {
            Storage::disk(Cv::DISK)->delete($cv->file_path);
        }

        $photos->delete($cv->content['photo'] ?? null);

        $cv->delete();

        if ($cv->is_primary) {
            Cv::where('user_id', Auth::id())->oldest('id')->first()?->update(['is_primary' => true]);
        }

        return back()->with('success', 'Đã xóa CV thành công.');
    }

    /**
     * Thêm các kỹ năng đọc được từ CV vào hồ sơ (giữ nguyên kỹ năng đã khai).
     */
    public function addCvSkillsToProfile(int $id, CvSkillExtractor $cvSkills)
    {
        $cv = Cv::findOrFail($id);
        Gate::authorize('manage', $cv);

        $skillIds = $cvSkills->scan($cv);

        if ($skillIds === []) {
            return back()->with('error', 'Không tìm thấy kỹ năng nào trong nội dung CV này.');
        }

        $added = count(Auth::user()->skills()->syncWithoutDetaching($skillIds)['attached']);

        return back()->with('success', $added > 0
            ? "Đã thêm {$added} kỹ năng từ CV vào hồ sơ của bạn."
            : 'Các kỹ năng trong CV đều đã có trong hồ sơ của bạn.');
    }

    /**
     * Đặt CV làm mặc định
     */
    public function setPrimaryCv($id)
    {
        $cv = Cv::findOrFail($id);
        Gate::authorize('manage', $cv);
        Cv::where('user_id', Auth::id())->update(['is_primary' => false]);
        $cv->update(['is_primary' => true]);

        return back()->with('success', 'Đã đặt hồ sơ này làm CV mặc định.');
    }

    /**
     * Trang cập nhật hồ sơ cá nhân & kỹ năng
     */
    public function profile()
    {
        $user = Auth::user();
        $skills = Skill::all();
        $userSkillIds = $user->skills->pluck('id')->toArray();

        return view('candidate.profile', compact('user', 'skills', 'userSkillIds'));
    }

    /**
     * Lưu cập nhật hồ sơ cá nhân
     */
    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'skills' => ['nullable', 'array'],
            'skills.*' => ['exists:skills,id'],
        ], [
            'name.required' => 'Họ và tên không được để trống.',
        ]);

        $user->update([
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'bio' => $validated['bio'] ?? null,
        ]);

        // Cập nhật kỹ năng ứng viên
        if (isset($validated['skills'])) {
            $user->skills()->sync($validated['skills']);
        } else {
            $user->skills()->detach();
        }

        return back()->with('success', 'Cập nhật thông tin hồ sơ và kỹ năng thành công!');
    }
}

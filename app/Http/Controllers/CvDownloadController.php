<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Cv;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\CvPhotoService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;

class CvDownloadController extends Controller
{
    public function show(int $id, CvPhotoService $photos): Response
    {
        $cv = Cv::findOrFail($id);
        $user = Auth::user();

        // Quy tắc truy cập nằm ở CvPolicy::view (Admin, chủ CV, hoặc NTD nhận hồ sơ còn hiệu lực).
        Gate::authorize('view', $cv);

        $disk = Storage::disk(Cv::DISK);
        if (! $cv->isOnline() && (! $cv->file_path || ! $disk->exists($cv->file_path))) {
            abort(404, 'Không tìm thấy tệp CV.');
        }

        if ($user->isEmployer()) {
            $this->markApplicationsAsViewed($cv, $user);
        }

        if ($cv->isOnline()) {
            return response()->view('candidate.cv-online', [
                'cv' => $cv,
                'content' => $cv->content ?? [],
                'isOwner' => $cv->user_id === $user->id,
                'photoUrl' => $photos->dataUri($cv->content['photo'] ?? null),
            ])->header('X-Robots-Tag', 'noindex');
        }

        $extension = $cv->file_type ?: pathinfo($cv->file_path, PATHINFO_EXTENSION) ?: 'pdf';
        $title = preg_replace('/\.(pdf|docx?|PDF|DOCX?)$/', '', $cv->title ?: 'cv');
        $safeName = trim(preg_replace('/[^a-zA-Z0-9_\-\p{L} ]/u', '_', $title)) ?: 'cv';
        $downloadName = $safeName.'.'.$extension;
        $asciiName = (Str::slug(Str::ascii($safeName)) ?: 'cv').'.'.$extension;

        if (strtolower($extension) === 'pdf') {
            return response($disk->get($cv->file_path), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_INLINE, $downloadName, $asciiName),
            ]);
        }

        return $disk->download($cv->file_path, $downloadName);
    }

    /**
     * Nhà tuyển dụng mở CV nghĩa là đã xem hồ sơ: chuyển "Đã nộp" sang "NTD đã xem" (mở khóa liên hệ,
     * ứng viên không rút được nữa) và báo cho ứng viên, giống cách các trang tuyển dụng thực tế vận hành.
     */
    protected function markApplicationsAsViewed(Cv $cv, User $employer): void
    {
        $cv->applications()
            ->where('status', ApplicationStatus::Submitted->value)
            ->whereHas('jobPost.company', fn ($q) => $q->where('user_id', $employer->id))
            ->with('jobPost')
            ->get()
            ->each(function (Application $application): void {
                $application->update(['status' => ApplicationStatus::Viewed->value]);
                UserNotification::notifyUser(
                    $application->user_id,
                    'application_status',
                    'Nhà tuyển dụng đã xem CV của bạn',
                    "Hồ sơ vị trí \"{$application->jobPost->title}\" đã được nhà tuyển dụng mở xem.",
                    route('candidate.applications')
                );
            });
    }
}

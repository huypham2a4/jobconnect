<?php

namespace App\Http\Controllers;

use App\Http\Requests\Candidate\SaveOnlineCvRequest;
use App\Models\Cv;
use App\Services\CvPhotoService;
use App\Services\CvSkillExtractor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Trình tạo CV online: ứng viên điền thông tin theo mẫu, hệ thống lưu nội dung và hiển thị thành CV hoàn chỉnh.
 */
class CvBuilderController extends Controller
{
    /**
     * Mẫu tạo CV mới: điền sẵn từ hồ sơ cá nhân, hoặc chép từ một CV online có sẵn (?from=id).
     */
    public function create(Request $request, CvPhotoService $photos): View
    {
        $user = Auth::user();
        $title = 'CV - '.$user->name;
        $content = [
            'theme' => array_key_first(SaveOnlineCvRequest::THEMES),
            'full_name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'objective' => $user->bio,
            'skills' => $user->skills()->orderBy('name')->pluck('name')->join(', '),
        ];

        $source = null;

        if ($request->filled('from')) {
            $source = $this->findOwnOnlineCv((int) $request->query('from'));
            $title = 'Bản sao - '.$source->title;
            $content = $source->content ?? [];
        }

        return view('candidate.cv-builder', [
            'cv' => null,
            'sourceCv' => $source,
            'title' => $title,
            'content' => $content,
            'isLocked' => false,
            'photoUrl' => $photos->dataUri($content['photo'] ?? null),
        ]);
    }

    /**
     * Tạo CV mới. Khi lưu từ bản sao (source_cv_id) mà không chọn ảnh khác, ảnh của CV gốc được chép sang tệp riêng.
     */
    public function store(SaveOnlineCvRequest $request, CvSkillExtractor $cvSkills, CvPhotoService $photos): RedirectResponse
    {
        $content = $request->cvContent();
        $photoPath = null;

        if ($request->hasFile('photo')) {
            $photoPath = $photos->store($request->file('photo'));
        } elseif (! $request->boolean('remove_photo') && $request->filled('source_cv_id')) {
            $source = $this->findOwnOnlineCv((int) $request->validated('source_cv_id'));
            $photoPath = $photos->duplicate($source->content['photo'] ?? null);
        }

        if ($photoPath !== null) {
            $content['photo'] = $photoPath;
        }

        $cv = Cv::create([
            'user_id' => Auth::id(),
            'title' => $request->validated('title'),
            'file_path' => null,
            'file_type' => Cv::TYPE_ONLINE,
            'content' => $content,
            'is_primary' => ! Cv::where('user_id', Auth::id())->exists(),
        ]);

        return redirect()->route('candidate.cvs')->with('success', $this->savedMessage('Đã tạo CV online thành công!', count($cvSkills->scan($cv))));
    }

    /**
     * CV đã dùng để ứng tuyển vẫn mở được nhưng chỉ lưu thành bản mới, để nhà tuyển dụng luôn xem đúng bản đã nhận.
     */
    public function edit(int $id, CvPhotoService $photos): View
    {
        $cv = $this->findOwnOnlineCv($id);
        $isLocked = $cv->applications()->exists();

        return view('candidate.cv-builder', [
            'cv' => $cv,
            'sourceCv' => $isLocked ? $cv : null,
            'title' => $cv->title,
            'content' => $cv->content ?? [],
            'isLocked' => $isLocked,
            'photoUrl' => $photos->dataUri($cv->content['photo'] ?? null),
        ]);
    }

    public function update(SaveOnlineCvRequest $request, int $id, CvSkillExtractor $cvSkills, CvPhotoService $photos): RedirectResponse
    {
        $cv = $this->findOwnOnlineCv($id);

        if ($cv->applications()->exists()) {
            return back()->withInput()->with('error', 'CV này đã dùng để ứng tuyển nên không sửa trực tiếp được. Hãy lưu thành CV mới.');
        }

        $content = $request->cvContent();
        $oldPhoto = $cv->content['photo'] ?? null;
        $newPhoto = match (true) {
            $request->hasFile('photo') => $photos->store($request->file('photo')),
            $request->boolean('remove_photo') => null,
            default => $oldPhoto,
        };

        if ($newPhoto !== null) {
            $content['photo'] = $newPhoto;
        }

        $cv->update([
            'title' => $request->validated('title'),
            'content' => $content,
        ]);

        if ($oldPhoto !== $newPhoto) {
            $photos->delete($oldPhoto);
        }

        return redirect()->route('candidate.cvs')->with('success', $this->savedMessage('Đã cập nhật nội dung CV.', count($cvSkills->scan($cv))));
    }

    /**
     * CV online của chính ứng viên; CV của người khác hoặc CV dạng tệp trả về 404.
     */
    protected function findOwnOnlineCv(int $id): Cv
    {
        $cv = Cv::findOrFail($id);
        Gate::authorize('manage', $cv);
        abort_unless($cv->isOnline(), 404);

        return $cv;
    }

    protected function savedMessage(string $message, int $skillCount): string
    {
        return $skillCount > 0
            ? "{$message} Hệ thống đọc được {$skillCount} kỹ năng trong CV."
            : "{$message} Chưa tìm thấy kỹ năng nào trùng với danh sách kỹ năng của hệ thống.";
    }
}

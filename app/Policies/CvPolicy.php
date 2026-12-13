<?php

namespace App\Policies;

use App\Enums\ApplicationStatus;
use App\Models\Cv;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Quyền truy cập tệp CV (lưu ở thư mục riêng tư, không công khai).
 */
class CvPolicy
{
    /**
     * Xem/tải CV: Admin, chủ CV, hoặc nhà tuyển dụng nhận hồ sơ còn hiệu lực có gắn CV này.
     */
    public function view(User $user, Cv $cv): Response
    {
        $canAccess = $user->isAdmin()
            || $cv->user_id === $user->id
            || ($user->isEmployer() && $cv->applications()
                ->where('status', '!=', ApplicationStatus::Withdrawn->value)
                ->whereHas('jobPost.company', fn ($query) => $query->where('user_id', $user->id))
                ->exists());

        return $canAccess
            ? Response::allow()
            : Response::deny('Bạn không có quyền truy cập tệp CV này.');
    }

    /**
     * Sửa tên, xóa, đặt làm CV mặc định: chỉ chủ CV. CV của người khác trả về 404.
     */
    public function manage(User $user, Cv $cv): Response
    {
        return $cv->user_id === $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}

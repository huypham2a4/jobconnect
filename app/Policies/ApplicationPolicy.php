<?php

namespace App\Policies;

use App\Models\Application;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Quyền thao tác trên hồ sơ ứng tuyển.
 * Hồ sơ không thuộc phạm vi của người dùng trả về 404 để không lộ dữ liệu.
 */
class ApplicationPolicy
{
    /**
     * Nhà tuyển dụng xử lý hồ sơ nộp vào tin của công ty mình (đổi trạng thái, mời phỏng vấn).
     */
    public function manage(User $user, Application $application): Response
    {
        return $user->isEmployer() && $application->jobPost?->company?->user_id === $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /**
     * Ứng viên thao tác trên hồ sơ của chính mình (rút hồ sơ, phản hồi lịch phỏng vấn).
     */
    public function own(User $user, Application $application): Response
    {
        return $application->user_id === $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}

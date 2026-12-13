<?php

namespace App\Policies;

use App\Models\JobPost;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Quyền thao tác trên tin tuyển dụng.
 * Tin của công ty khác trả về 404 để không lộ việc tin đó có tồn tại.
 */
class JobPostPolicy
{
    /**
     * Nhà tuyển dụng chỉ sửa, đóng/mở, gia hạn, xóa tin của công ty mình.
     */
    public function manage(User $user, JobPost $jobPost): Response
    {
        return $user->isEmployer() && $jobPost->company?->user_id === $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}

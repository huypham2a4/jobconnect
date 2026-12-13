<?php

namespace App\Providers;

use App\Models\RolePermission;
use App\Models\UserNotification;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::defaultView('components.pagination');

        // Tham số {id} trên mọi route chỉ nhận số: /jobs/abc trả về 404 thay vì lỗi.
        Route::pattern('id', '[0-9]+');

        // Mật khẩu tối thiểu 8 ký tự, có cả chữ và số (dùng chung cho đăng ký, đặt lại và đổi mật khẩu).
        Password::defaults(fn (): Password => Password::min(8)->letters()->numbers());

        View::composer('layouts.app', function ($view): void {
            $user = Auth::user();
            $accessPermissions = $user && $user->is_active ? RolePermission::forRole($user->role) : [];
            $unreadNotificationsCount = 0;
            $recentNotifications = collect();

            if ($user && $user->is_active && Schema::hasTable('user_notifications')) {
                $unreadNotificationsCount = UserNotification::where('user_id', $user->id)->unread()->count();
                $recentNotifications = UserNotification::where('user_id', $user->id)->latest()->take(5)->get();
            }

            $view->with(compact('accessPermissions', 'unreadNotificationsCount', 'recentNotifications'));
        });

        View::composer(['home', 'jobs.index', 'jobs.show', 'companies.show', 'candidate.saved'], function ($view): void {
            $savedJobIds = Auth::check() && Auth::user()->isCandidate()
                ? Auth::user()->savedJobs()->pluck('job_posts.id')->all()
                : [];
            $view->with('savedJobIds', $savedJobIds);
        });
    }
}

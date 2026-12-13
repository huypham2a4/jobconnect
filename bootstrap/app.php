<?php

use App\Http\Middleware\ActiveUserMiddleware;
use App\Http\Middleware\EnsurePermission;
use App\Http\Middleware\EnsureSessionPasswordIsCurrent;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'active' => ActiveUserMiddleware::class,
            'role' => RoleMiddleware::class,
            'permission' => EnsurePermission::class,
        ]);

        // Phiên đăng nhập bị vô hiệu khi mật khẩu đổi ở thiết bị khác.
        $middleware->web(append: [EnsureSessionPasswordIsCurrent::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

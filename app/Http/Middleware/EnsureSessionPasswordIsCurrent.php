<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Đăng xuất phiên cũ khi mật khẩu tài khoản đã được đổi ở thiết bị khác (đổi mật khẩu hoặc đặt lại mật khẩu).
 *
 * Mỗi phiên ghi nhớ dấu vân tay của mật khẩu lúc đăng nhập. Cùng tài khoản mà dấu vân tay
 * không còn khớp nghĩa là mật khẩu đã đổi, nên phiên này phải đăng nhập lại.
 */
class EnsureSessionPasswordIsCurrent
{
    public const SESSION_KEY = 'auth.password_fingerprint';

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $request->hasSession()) {
            return $next($request);
        }

        $stored = $request->session()->get(self::SESSION_KEY);

        if (is_array($stored) && $stored['user_id'] === $user->id && ! hash_equals($stored['hash'], self::fingerprint($user))) {
            Auth::guard('web')->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', 'Mật khẩu tài khoản vừa được thay đổi. Vui lòng đăng nhập lại.');
        }

        self::remember($request, $user);

        return $next($request);
    }

    /**
     * Ghi dấu vân tay mật khẩu hiện tại vào phiên (gọi sau khi đăng nhập hoặc tự đổi mật khẩu).
     */
    public static function remember(Request $request, User $user): void
    {
        $request->session()->put(self::SESSION_KEY, [
            'user_id' => $user->id,
            'hash' => self::fingerprint($user),
        ]);
    }

    protected static function fingerprint(User $user): string
    {
        return hash_hmac('sha256', (string) $user->getAuthPassword(), (string) config('app.key'));
    }
}

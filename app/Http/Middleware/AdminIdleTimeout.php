<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminIdleTimeout
{
    public const SESSION_KEY = 'admin_last_activity_at';
    public const PASSWORD_CHANGED_SESSION_KEY = 'admin_password_changed_at';

    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::guard('admin')->check()) {
            $admin = Auth::guard('admin')->user();
            if ($admin && $admin->password_changed_at !== null) {
                $sessionPasswordAt = $request->session()->get(self::PASSWORD_CHANGED_SESSION_KEY);
                if ($sessionPasswordAt === null || (int) $sessionPasswordAt < $admin->password_changed_at->timestamp) {
                    Auth::guard('admin')->logout();
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();

                    if ($request->expectsJson()) {
                        return response()->json([
                            'message' => 'Kata sandi admin telah diperbarui. Silakan masuk kembali.',
                        ], 401);
                    }

                    return redirect()->route('admin.login')
                        ->with('error', 'Kata sandi admin telah diperbarui di perangkat lain. Silakan masuk kembali.');
                }
            }

            $timeoutSeconds = max(5, (int) config('security.admin_idle_timeout_minutes', 30)) * 60;
            $lastActivity = $request->session()->get(self::SESSION_KEY);
            $now = now()->timestamp;

            if ($lastActivity !== null && ($now - (int) $lastActivity) > $timeoutSeconds) {
                Auth::guard('admin')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'Sesi admin berakhir karena tidak ada aktivitas. Silakan masuk kembali.',
                    ], 401);
                }

                return redirect()->route('admin.login')
                    ->with('error', 'Sesi admin berakhir karena tidak ada aktivitas. Silakan masuk kembali.');
            }

            $request->session()->put(self::SESSION_KEY, $now);
        }

        return $next($request);
    }
}

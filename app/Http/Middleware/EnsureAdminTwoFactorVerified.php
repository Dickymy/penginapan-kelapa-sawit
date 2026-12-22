<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminTwoFactorVerified
{
    public const SESSION_VERIFIED_KEY = 'admin_2fa_verified_at';

    public function handle(Request $request, Closure $next): Response
    {
        $admin = Auth::guard('admin')->user();
        if (! $admin) {
            return $next($request);
        }

        // Allow 2FA setup/challenge and logout routes without redirect loops
        if ($request->routeIs('admin.two-factor.*', 'admin.logout')) {
            return $next($request);
        }

        // Always enforce 2FA verification if this admin has opted into 2FA, even when global requirement is off
        if ($admin->hasTwoFactorEnabled()) {
            if (! $request->session()->has(self::SESSION_VERIFIED_KEY)) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'Verifikasi kode 2FA diperlukan.',
                    ], 403);
                }

                return redirect()->route('admin.two-factor.challenge');
            }

            return $next($request);
        }

        if (! config('security.admin_require_2fa', true)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Verifikasi 2 langkah (2FA) wajib diaktifkan untuk akun admin.',
            ], 403);
        }

        return redirect()->route('admin.two-factor.setup')
            ->with('warning', 'Demi keamanan, aktifkan autentikasi 2 langkah (2FA) sebelum mengakses panel admin.');
    }
}

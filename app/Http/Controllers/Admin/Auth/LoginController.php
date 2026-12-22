<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Http\Middleware\AdminIdleTimeout;
use App\Http\Middleware\EnsureAdminTwoFactorVerified;
use App\Http\Requests\Admin\AdminLoginRequest;
use App\Mail\AdminNewLoginAlertMail;
use App\Models\Admin;
use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function showLoginForm(): View
    {
        return view('admin.auth.login');
    }

    public function login(AdminLoginRequest $request): RedirectResponse
    {
        $credentials = $request->only('email', 'password');
        $email = strtolower(trim($credentials['email']));
        $credentials['email'] = $email;

        $existingAdmin = Admin::where('email', $email)->first();

        // Enforce progressive account lockout before validating password
        if ($existingAdmin && $existingAdmin->isLockedOut()) {
            AuditLog::record(
                action: 'admin_login_blocked_lockout',
                actorType: 'admin',
                actorId: $existingAdmin->id,
                subjectType: 'admin',
                subjectId: $existingAdmin->id,
                metadata: ['locked_until' => $existingAdmin->locked_until?->toIso8601String()],
            );

            $minutes = $existingAdmin->remainingLockoutMinutes();

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => "Akun sementara dikunci karena terlalu banyak percobaan gagal. Coba lagi dalam {$minutes} menit.",
                ]);
        }

        if (! Auth::guard('admin')->attempt($credentials, $request->boolean('remember'))) {
            if ($existingAdmin) {
                $maxAttempts = max(3, (int) config('security.admin_max_login_attempts', 5));
                $lockoutMinutes = max(5, (int) config('security.admin_lockout_minutes', 15));
                $attempts = $existingAdmin->failed_login_attempts + 1;

                $updates = ['failed_login_attempts' => $attempts];
                $lockedNow = false;

                if ($attempts >= $maxAttempts) {
                    $updates['locked_until'] = now()->addMinutes($lockoutMinutes);
                    $updates['failed_login_attempts'] = 0;
                    $lockedNow = true;
                }

                $existingAdmin->forceFill($updates)->save();

                AuditLog::record(
                    action: $lockedNow ? 'admin_account_locked' : 'admin_login_failed',
                    actorType: 'admin',
                    actorId: $existingAdmin->id,
                    subjectType: 'admin',
                    subjectId: $existingAdmin->id,
                    metadata: ['attempts' => $attempts, 'locked' => $lockedNow],
                );
            } else {
                AuditLog::record(
                    action: 'admin_login_failed',
                    actorType: 'guest',
                    metadata: ['email_hash' => hash('sha256', $email)],
                );
            }

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => 'Email atau kata sandi tidak sesuai.']);
        }

        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();

        if (! $admin->is_active) {
            AuditLog::record(
                action: 'admin_login_blocked_inactive',
                actorType: 'admin',
                actorId: $admin->id,
                subjectType: 'admin',
                subjectId: $admin->id,
            );

            Auth::guard('admin')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau kata sandi tidak sesuai.']);
        }

        $previousIp = $admin->last_login_ip;
        $currentIp = (string) $request->ip();
        $userAgent = substr((string) $request->userAgent(), 0, 500);

        $admin->forceFill([
            'failed_login_attempts' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
            'last_login_ip' => $currentIp,
            'last_login_user_agent' => $userAgent,
        ])->save();

        $request->session()->regenerate();
        $request->session()->put(AdminIdleTimeout::SESSION_KEY, now()->timestamp);
        if ($admin->password_changed_at !== null) {
            $request->session()->put(AdminIdleTimeout::PASSWORD_CHANGED_SESSION_KEY, $admin->password_changed_at->timestamp);
        }
        $request->session()->forget(EnsureAdminTwoFactorVerified::SESSION_VERIFIED_KEY);

        AuditLog::record(
            action: 'admin_login_success',
            actorType: 'admin',
            actorId: $admin->id,
            subjectType: 'admin',
            subjectId: $admin->id,
            metadata: ['new_ip' => $previousIp !== null && $previousIp !== $currentIp],
        );

        // Notify admin by email when logging in from a new IP address (max 1 per IP per day)
        if ($previousIp !== null && $previousIp !== $currentIp && filled($admin->email)) {
            $todayWita = now()->timezone('Asia/Makassar')->toDateString();

            app(\App\Services\EmailDispatcher::class)->sendOnce(
                type: 'admin_new_login',
                recipient: $admin->email,
                mailable: new AdminNewLoginAlertMail(
                    admin: $admin,
                    ipAddress: $currentIp,
                    userAgent: $userAgent ?: 'Tidak diketahui',
                    loginTimeWita: now()->timezone('Asia/Makassar')->format('d M Y, H:i') . ' WITA',
                ),
                dedupeKey: "admin_new_login:admin:{$admin->id}:ip:" . md5($currentIp) . ":{$todayWita}",
                metadata: ['admin_id' => $admin->id, 'ip' => $currentIp],
                respectToggle: false,
            );
        }

        if ($admin->hasTwoFactorEnabled()) {
            return redirect()->route('admin.two-factor.challenge');
        }

        if (config('security.admin_require_2fa', true)) {
            return redirect()->route('admin.two-factor.setup')
                ->with('warning', 'Aktifkan autentikasi 2 langkah (2FA) untuk mengamankan akun admin Anda.');
        }

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $adminId = Auth::guard('admin')->id();

        if ($adminId) {
            AuditLog::record(
                action: 'admin_logout',
                actorType: 'admin',
                actorId: $adminId,
                subjectType: 'admin',
                subjectId: $adminId,
            );
        }

        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('success', 'Anda berhasil keluar dari panel admin.');
    }
}

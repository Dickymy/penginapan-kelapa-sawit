<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Http\Middleware\AdminIdleTimeout;
use App\Http\Middleware\EnsureAdminTwoFactorVerified;
use App\Http\Requests\Admin\ConfirmTwoFactorRequest;
use App\Http\Requests\Admin\VerifyTwoFactorRequest;
use App\Models\Admin;
use App\Models\AuditLog;
use App\Services\AdminTwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TwoFactorController extends Controller
{
    private const PENDING_SECRET_SESSION_KEY = 'admin_2fa_pending_secret';
    private const FLASH_RECOVERY_CODES_KEY = 'admin_2fa_fresh_recovery_codes';

    public function __construct(
        private readonly AdminTwoFactorService $twoFactorService,
    ) {}

    public function showSetup(Request $request): View|RedirectResponse
    {
        /** @var Admin $admin */
        $admin = $request->user('admin');

        if ($admin->hasTwoFactorEnabled()) {
            return redirect()->route('admin.dashboard');
        }

        $secret = $request->session()->get(self::PENDING_SECRET_SESSION_KEY);
        if (! is_string($secret) || strlen($secret) < 16) {
            $secret = $this->twoFactorService->generateSecret();
            $request->session()->put(self::PENDING_SECRET_SESSION_KEY, $secret);
        }

        $qrSvg = $this->twoFactorService->getQrCodeSvg($admin, $secret);

        return view('admin.auth.two-factor-setup', compact('admin', 'secret', 'qrSvg'));
    }

    public function confirmSetup(ConfirmTwoFactorRequest $request): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = $request->user('admin');

        if ($admin->hasTwoFactorEnabled()) {
            return redirect()->route('admin.dashboard');
        }

        $secret = $request->session()->get(self::PENDING_SECRET_SESSION_KEY);
        if (! is_string($secret) || strlen($secret) < 16) {
            return redirect()->route('admin.two-factor.setup')
                ->with('error', 'Sesi pengaturan 2FA kedaluwarsa. Silakan pindai ulang kode QR.');
        }

        if (! $this->twoFactorService->verifyCode($admin, $secret, (string) $request->input('code'))) {
            return back()->withErrors([
                'code' => 'Kode 6 digit tidak valid atau sudah kedaluwarsa. Periksa waktu di perangkat Anda lalu coba lagi.',
            ]);
        }

        $recoveryCodes = $this->twoFactorService->enable($admin, $secret);

        $request->session()->forget(self::PENDING_SECRET_SESSION_KEY);
        $request->session()->regenerate();
        $request->session()->put(EnsureAdminTwoFactorVerified::SESSION_VERIFIED_KEY, now()->timestamp);
        $request->session()->put(AdminIdleTimeout::SESSION_KEY, now()->timestamp);
        $request->session()->put(self::FLASH_RECOVERY_CODES_KEY, $recoveryCodes);

        return redirect()->route('admin.two-factor.recovery-codes')
            ->with('success', 'Autentikasi 2 langkah (2FA) berhasil diaktifkan. Simpan kode pemulihan di tempat aman.');
    }

    public function showRecoveryCodes(Request $request): View|RedirectResponse
    {
        $codes = $request->session()->pull(self::FLASH_RECOVERY_CODES_KEY);

        if (! is_array($codes) || empty($codes)) {
            return redirect()->route('admin.security.index');
        }

        return view('admin.auth.two-factor-recovery-codes', compact('codes'));
    }

    public function showChallenge(Request $request): View|RedirectResponse
    {
        /** @var Admin $admin */
        $admin = $request->user('admin');

        if (! $admin->hasTwoFactorEnabled()) {
            return redirect()->route('admin.two-factor.setup');
        }

        if ($request->session()->has(EnsureAdminTwoFactorVerified::SESSION_VERIFIED_KEY)) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.two-factor-challenge', compact('admin'));
    }

    public function verifyChallenge(VerifyTwoFactorRequest $request): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = $request->user('admin');

        if (! $admin->hasTwoFactorEnabled()) {
            return redirect()->route('admin.two-factor.setup');
        }

        $verified = false;
        $usedRecovery = false;

        if ($request->filled('recovery_code')) {
            $verified = $this->twoFactorService->consumeRecoveryCode(
                $admin,
                (string) $request->input('recovery_code')
            );
            $usedRecovery = $verified;
        } elseif ($request->filled('code')) {
            $verified = $this->twoFactorService->verifyCode(
                $admin,
                (string) $admin->two_factor_secret,
                (string) $request->input('code')
            );
        }

        if (! $verified) {
            AuditLog::record(
                action: 'admin_2fa_failed',
                actorType: 'admin',
                actorId: $admin->id,
                subjectType: 'admin',
                subjectId: $admin->id,
            );

            $field = $request->filled('recovery_code') ? 'recovery_code' : 'code';

            return back()->withErrors([
                $field => $field === 'recovery_code'
                    ? 'Kode pemulihan tidak valid atau sudah pernah digunakan.'
                    : 'Kode 6 digit tidak sesuai. Silakan coba lagi.',
            ]);
        }

        $request->session()->regenerate();
        $request->session()->put(EnsureAdminTwoFactorVerified::SESSION_VERIFIED_KEY, now()->timestamp);
        $request->session()->put(AdminIdleTimeout::SESSION_KEY, now()->timestamp);

        if (! $usedRecovery) {
            AuditLog::record(
                action: 'admin_2fa_verified',
                actorType: 'admin',
                actorId: $admin->id,
                subjectType: 'admin',
                subjectId: $admin->id,
            );
        }

        $redirect = redirect()->intended(route('admin.dashboard'));

        if ($usedRecovery) {
            $redirect->with('warning', 'Anda masuk menggunakan kode pemulihan. Segera buat ulang kode pemulihan di menu Keamanan Akun jika tersisa sedikit.');
        }

        return $redirect;
    }
}

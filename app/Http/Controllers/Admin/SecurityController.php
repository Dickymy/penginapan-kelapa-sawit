<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\AdminIdleTimeout;
use App\Http\Middleware\EnsureAdminTwoFactorVerified;
use App\Http\Requests\Admin\RegenerateRecoveryCodesRequest;
use App\Http\Requests\Admin\UpdateAdminPasswordRequest;
use App\Models\Admin;
use App\Models\AuditLog;
use App\Services\AdminTwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SecurityController extends Controller
{
    public function __construct(
        private readonly AdminTwoFactorService $twoFactorService,
    ) {}

    public function index(Request $request): View
    {
        /** @var Admin $admin */
        $admin = $request->user('admin');

        $recentLogs = AuditLog::where('actor_type', 'admin')
            ->where('actor_id', $admin->id)
            ->orderByDesc('created_at')
            ->limit(15)
            ->get();

        $freshRecoveryCodes = $request->session()->pull('admin_security_fresh_codes');

        return view('admin.security.index', compact('admin', 'recentLogs', 'freshRecoveryCodes'));
    }

    public function updatePassword(UpdateAdminPasswordRequest $request): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = $request->user('admin');

        $changedAt = now();
        $admin->forceFill([
            'password' => Hash::make((string) $request->input('password')),
            'remember_token' => Str::random(60),
            'password_changed_at' => $changedAt,
        ])->save();

        // Invalidate other sessions belonging to THIS admin when using database session driver
        if (config('session.driver') === 'database') {
            $currentSessionId = $request->session()->getId();
            $guardSessionKey = Auth::guard('admin')->getName();
            $table = config('session.table', 'sessions');
            $isEncrypted = (bool) config('session.encrypt', false);
            $idsToDelete = [];

            foreach (DB::table($table)->where('id', '!=', $currentSessionId)->cursor() as $row) {
                $decoded = base64_decode((string) $row->payload, true);
                if ($decoded === false) {
                    continue;
                }
                if ($isEncrypted) {
                    try {
                        $decoded = Crypt::decrypt($decoded, false);
                    } catch (\Throwable) {
                        // Fall through to plain unserialize attempt if session predated encryption
                    }
                }
                $data = @unserialize($decoded, ['allowed_classes' => false]);
                if (is_array($data) && isset($data[$guardSessionKey]) && (int) $data[$guardSessionKey] === (int) $admin->id) {
                    $idsToDelete[] = $row->id;
                }
            }

            if (! empty($idsToDelete)) {
                DB::table($table)->whereIn('id', $idsToDelete)->delete();
            }
        }

        $request->session()->regenerate();
        $request->session()->put(AdminIdleTimeout::SESSION_KEY, now()->timestamp);
        $request->session()->put(AdminIdleTimeout::PASSWORD_CHANGED_SESSION_KEY, $changedAt->timestamp);
        if ($admin->hasTwoFactorEnabled()) {
            $request->session()->put(EnsureAdminTwoFactorVerified::SESSION_VERIFIED_KEY, now()->timestamp);
        }

        AuditLog::record(
            action: 'admin_password_changed',
            actorType: 'admin',
            actorId: $admin->id,
            subjectType: 'admin',
            subjectId: $admin->id,
        );

        return back()->with('success', 'Kata sandi admin berhasil diperbarui.');
    }

    public function regenerateRecoveryCodes(RegenerateRecoveryCodesRequest $request): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = $request->user('admin');

        if (! $admin->hasTwoFactorEnabled()) {
            return redirect()->route('admin.two-factor.setup');
        }

        $plainCodes = $this->twoFactorService->regenerateRecoveryCodes($admin);
        $request->session()->put('admin_security_fresh_codes', $plainCodes);

        return redirect()->route('admin.security.index')
            ->with('success', 'Kode pemulihan 2FA baru telah dibuat. Kode lama sudah tidak berlaku.');
    }
}

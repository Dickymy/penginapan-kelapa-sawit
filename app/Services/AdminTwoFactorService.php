<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\AuditLog;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

class AdminTwoFactorService
{
    private Google2FA $google2fa;

    public function __construct()
    {
        $this->google2fa = new Google2FA();
    }

    /**
     * Generate a new Base32 TOTP secret.
     */
    public function generateSecret(): string
    {
        return $this->google2fa->generateSecretKey(32);
    }

    /**
     * Build otpauth:// QR SVG for authenticator apps (Google Authenticator, Authy, 1Password, etc.).
     */
    public function getQrCodeSvg(Admin $admin, string $secret): string
    {
        $issuer = config('app.name', 'Penginapan Kelapa Sawit');
        $otpAuthUrl = $this->google2fa->getQRCodeUrl($issuer, $admin->email, $secret);

        $renderer = new ImageRenderer(
            new RendererStyle(220, 1),
            new SvgImageBackEnd()
        );

        $writer = new Writer($renderer);

        return $writer->writeString($otpAuthUrl);
    }

    /**
     * Verify a 6-digit TOTP code with replay protection.
     */
    public function verifyCode(Admin $admin, string $secret, string $code): bool
    {
        $normalized = preg_replace('/\D+/', '', $code);
        if (strlen($normalized) !== 6) {
            return false;
        }

        $replayKey = "admin_2fa_used:{$admin->id}:{$normalized}";
        if (Cache::has($replayKey)) {
            return false;
        }

        $valid = (bool) $this->google2fa->verifyKey($secret, $normalized, 1);

        if ($valid) {
            // Prevent same 6-digit code from being replayed within 90 seconds
            Cache::put($replayKey, true, now()->addSeconds(90));
        }

        return $valid;
    }

    /**
     * Generate plain one-time recovery codes (XXXX-XXXX).
     *
     * @return array<int, string>
     */
    public function generateRecoveryCodes(int $count = 8): array
    {
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $codes[] = strtoupper(Str::random(4)) . '-' . strtoupper(Str::random(4));
        }

        return $codes;
    }

    /**
     * Hash recovery codes before storage.
     *
     * @param  array<int, string>  $plainCodes
     * @return array<int, string>
     */
    public function hashRecoveryCodes(array $plainCodes): array
    {
        return array_map(fn (string $code) => $this->hashRecoveryCode($code), $plainCodes);
    }

    /**
     * Enable and confirm 2FA for an admin atomically.
     *
     * @return array<int, string> Plain recovery codes (shown once to admin)
     */
    public function enable(Admin $admin, string $secret): array
    {
        $plainCodes = $this->generateRecoveryCodes();
        $hashedCodes = $this->hashRecoveryCodes($plainCodes);

        DB::transaction(function () use ($admin, $secret, $hashedCodes) {
            $locked = Admin::where('id', $admin->id)->lockForUpdate()->firstOrFail();
            $locked->forceFill([
                'two_factor_secret' => $secret,
                'two_factor_recovery_codes' => $hashedCodes,
                'two_factor_confirmed_at' => now(),
            ])->save();

            AuditLog::record(
                action: 'admin_2fa_enabled',
                actorType: 'admin',
                actorId: $locked->id,
                subjectType: 'admin',
                subjectId: $locked->id,
            );
        });

        $admin->refresh();

        return $plainCodes;
    }

    /**
     * Consume a one-time recovery code safely with constant-time comparison and row locking.
     */
    public function consumeRecoveryCode(Admin $admin, string $inputCode): bool
    {
        $inputHash = $this->hashRecoveryCode($inputCode);

        return DB::transaction(function () use ($admin, $inputHash) {
            $locked = Admin::where('id', $admin->id)->lockForUpdate()->first();
            if (! $locked || ! is_array($locked->two_factor_recovery_codes)) {
                return false;
            }

            $storedHashes = $locked->two_factor_recovery_codes;
            $matchedIndex = null;

            foreach ($storedHashes as $idx => $storedHash) {
                if (is_string($storedHash) && hash_equals($storedHash, $inputHash)) {
                    $matchedIndex = $idx;
                    break;
                }
            }

            if ($matchedIndex === null) {
                return false;
            }

            unset($storedHashes[$matchedIndex]);
            $remaining = array_values($storedHashes);

            $locked->forceFill([
                'two_factor_recovery_codes' => $remaining,
            ])->save();

            AuditLog::record(
                action: 'admin_2fa_recovery_used',
                actorType: 'admin',
                actorId: $locked->id,
                subjectType: 'admin',
                subjectId: $locked->id,
                metadata: ['remaining_codes' => count($remaining)],
            );

            return true;
        });
    }

    /**
     * Regenerate recovery codes for an admin with 2FA already enabled.
     *
     * @return array<int, string>
     */
    public function regenerateRecoveryCodes(Admin $admin): array
    {
        $plainCodes = $this->generateRecoveryCodes();
        $hashedCodes = $this->hashRecoveryCodes($plainCodes);

        DB::transaction(function () use ($admin, $hashedCodes) {
            $locked = Admin::where('id', $admin->id)->lockForUpdate()->firstOrFail();
            $locked->forceFill([
                'two_factor_recovery_codes' => $hashedCodes,
            ])->save();

            AuditLog::record(
                action: 'admin_2fa_recovery_regenerated',
                actorType: 'admin',
                actorId: $locked->id,
                subjectType: 'admin',
                subjectId: $locked->id,
            );
        });

        $admin->refresh();

        return $plainCodes;
    }

    private function hashRecoveryCode(string $code): string
    {
        $normalized = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code));

        return hash('sha256', $normalized);
    }
}

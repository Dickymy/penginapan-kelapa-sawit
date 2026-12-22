<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SocialAccount;
use App\Models\User;
use App\Support\SafeRedirect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
    public function redirect(): RedirectResponse
    {
        $isLinking = Auth::check();

        if (blank(config('services.google.client_id')) || blank(config('services.google.client_secret'))) {
            $fallbackRoute = $isLinking ? 'member.profile.security' : 'login';

            return redirect()->route($fallbackRoute)
                ->with('error', 'Login dengan Google belum tersedia saat ini. Silakan masuk menggunakan email dan kata sandi.');
        }

        if ($isLinking) {
            session(['google_linking_user_id' => Auth::id()]);
        } else {
            session()->forget('google_linking_user_id');
        }

        return Socialite::driver('google')->redirect();
    }

    public function callback(): RedirectResponse
    {
        $linkingUserId = session()->pull('google_linking_user_id');
        $isLinkingFlow = $linkingUserId !== null && Auth::check() && (int) Auth::id() === (int) $linkingUserId;

        if (request()->filled('error')) {
            $oauthError = (string) request()->query('error');
            $fallbackRoute = $isLinkingFlow ? 'member.profile.security' : 'login';

            if ($oauthError === 'access_denied') {
                return redirect()->route($fallbackRoute)
                    ->with('info', $isLinkingFlow ? 'Penghubungan akun Google dibatalkan.' : 'Login dengan Google dibatalkan.');
            }

            Log::warning('Google OAuth callback returned error query', [
                'error' => $oauthError,
            ]);

            return redirect()->route($fallbackRoute)
                ->with('error', $isLinkingFlow
                    ? 'Gagal menghubungkan akun Google. Silakan coba lagi.'
                    : 'Login dengan Google tidak berhasil. Silakan coba lagi atau masuk pakai email.');
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Exception $e) {
            Log::warning('Google OAuth callback gagal', [
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);

            $fallbackRoute = $isLinkingFlow ? 'member.profile.security' : 'login';

            return redirect()->route($fallbackRoute)
                ->with('error', $isLinkingFlow
                    ? 'Gagal menghubungkan akun Google. Silakan coba lagi.'
                    : 'Login dengan Google tidak berhasil. Silakan coba lagi atau masuk pakai email.');
        }

        $rawEmail = $googleUser->getEmail();
        $emailVerified = filter_var(
            $googleUser->user['email_verified'] ?? $googleUser->user['verified_email'] ?? false,
            FILTER_VALIDATE_BOOLEAN
        );

        // Dedicated linking flow for already-authenticated email/password member
        if ($isLinkingFlow) {
            return $this->completeAuthenticatedLinking(Auth::user(), $googleUser, $rawEmail, $emailVerified);
        }

        // Check existing social account
        $socialAccount = SocialAccount::where('provider', 'google')
            ->where('provider_user_id', $googleUser->getId())
            ->first();

        if ($socialAccount) {
            $user = $socialAccount->user;

            // Block missing or inactive users
            if (!$user || !$user->is_active) {
                return redirect()->route('login')
                    ->with('error', 'Akun Anda tidak dapat digunakan. Silakan hubungi penginapan.');
            }

            // Sinkronkan status verifikasi jika email Google terverifikasi dan cocok dengan email akun
            if (
                ! $user->hasVerifiedEmail()
                && $emailVerified
                && filled($rawEmail)
                && strtolower(trim($rawEmail)) === strtolower(trim((string) $user->email))
            ) {
                $user->forceFill(['email_verified_at' => now()])->save();

                if (! $socialAccount->provider_email_verified) {
                    $socialAccount->update(['provider_email_verified' => true]);
                }
            }

            Auth::login($user);
            request()->session()->regenerate();
            $updateData = ['last_login_at' => now()];
            if ($googleUser->getAvatar() && $user->avatar_url !== $googleUser->getAvatar()) {
                $updateData['avatar_url'] = $googleUser->getAvatar();
            }
            $user->update($updateData);

            // Jika email masih belum terverifikasi, kirim tautan verifikasi otomatis
            if (! $user->hasVerifiedEmail()) {
                $this->sendVerificationOnce($user);

                return redirect()->route('verification.notice')
                    ->with('status', 'verification-link-sent');
            }

            $firstName = Str::before(trim((string) $user->name), ' ');

            return redirect()->intended(SafeRedirect::defaultMemberHome())
                ->with('toast_success', 'Selamat datang kembali, ' . $firstName . '.');
        }

        if (blank($rawEmail)) {
            return redirect()->route('login')
                ->with('error', 'Akun Google Anda tidak menyediakan alamat email yang valid. Silakan masuk dengan email dan kata sandi.');
        }

        $email = strtolower(trim($rawEmail));
        $googleName = trim((string) ($googleUser->getName() ?: $googleUser->getNickname() ?: explode('@', $email)[0]));

        // Use transaction to prevent race conditions / duplicate users
        $result = DB::transaction(function () use ($googleUser, $email, $emailVerified, $googleName) {
            $user = User::where('email', $email)->first();
            $isNewUser = false;

            if (!$user) {
                $user = User::create([
                    'name' => $googleName,
                    'email' => $email,
                    'avatar_url' => $googleUser->getAvatar(),
                    'is_active' => true,
                ]);

                if ($emailVerified) {
                    $user->forceFill(['email_verified_at' => now()])->save();
                }

                $isNewUser = true;
            } else {
                // Block inactive users
                if (!$user->is_active) {
                    return ['user' => null, 'isNewUser' => false, 'blocked' => true, 'unverified_link' => false];
                }

                // Prevent account takeover: refuse to auto-link to an existing account unless Google verified the email
                if (!$emailVerified) {
                    return ['user' => null, 'isNewUser' => false, 'blocked' => false, 'unverified_link' => true];
                }

                // Link existing account - update avatar if not set
                if (!$user->avatar_url && $googleUser->getAvatar()) {
                    $user->update(['avatar_url' => $googleUser->getAvatar()]);
                }

                // Mark email as verified if Google verified it (email_verified_at is not mass-assignable)
                if (!$user->email_verified_at) {
                    $user->forceFill(['email_verified_at' => now()])->save();
                }
            }

            // Create social account link (use firstOrCreate to prevent duplicates)
            SocialAccount::firstOrCreate([
                'user_id' => $user->id,
                'provider' => 'google',
                'provider_user_id' => $googleUser->getId(),
            ], [
                'provider_email' => $email,
                'provider_email_verified' => $emailVerified,
            ]);

            return ['user' => $user, 'isNewUser' => $isNewUser, 'blocked' => false, 'unverified_link' => false];
        });

        // Handle blocked user
        if ($result['blocked']) {
            return redirect()->route('login')
                ->with('error', 'Akun Anda tidak dapat digunakan. Silakan hubungi penginapan.');
        }

        if ($result['unverified_link']) {
            return redirect()->route('login')
                ->with('error', 'Email Google Anda belum terverifikasi sehingga tidak dapat dihubungkan otomatis ke akun yang sudah terdaftar.');
        }

        $user = $result['user'];
        $isNewUser = $result['isNewUser'];

        Auth::login($user);
        request()->session()->regenerate();
        $user->update(['last_login_at' => now()]);

        // Jika email belum terverifikasi, kirim tautan verifikasi OTOMATIS (tanpa menunggu klik "kirim ulang")
        if (! $user->hasVerifiedEmail()) {
            $this->sendVerificationOnce($user);

            return redirect()->route('verification.notice')
                ->with('status', 'verification-link-sent');
        }

        // Determine redirect based on profile completeness
        if ($isNewUser || empty($user->whatsapp)) {
            session(['show_onboarding' => true]);

            $message = $isNewUser
                ? 'Akun Google berhasil terhubung. Selamat datang!'
                : 'Akun Google berhasil dihubungkan.';

            return redirect()->intended(SafeRedirect::defaultMemberHome())
                ->with('toast_success', $message);
        }

        $firstName = Str::before(trim((string) $user->name), ' ');

        return redirect()->intended(SafeRedirect::defaultMemberHome())
            ->with('toast_success', 'Selamat datang kembali, ' . $firstName . '.');
    }

    /**
     * Hubungkan akun Google ke akun member yang sedang login tanpa mengganti sesi pengguna.
     */
    private function completeAuthenticatedLinking(
        User $currentUser,
        \Laravel\Socialite\Contracts\User $googleUser,
        ?string $rawEmail,
        bool $emailVerified
    ): RedirectResponse {
        if (blank($rawEmail) || ! $emailVerified) {
            return redirect()->route('member.profile.security')
                ->with('error', 'Email akun Google belum terverifikasi sehingga tidak dapat dihubungkan.');
        }

        $googleEmail = strtolower(trim($rawEmail));
        if ($googleEmail !== strtolower(trim((string) $currentUser->email))) {
            return redirect()->route('member.profile.security')
                ->with('error', 'Gunakan akun Google dengan alamat email yang sama (' . $currentUser->email . ').');
        }

        $existingSocial = SocialAccount::where('provider', 'google')
            ->where('provider_user_id', $googleUser->getId())
            ->first();

        if ($existingSocial && (int) $existingSocial->user_id !== (int) $currentUser->id) {
            return redirect()->route('member.profile.security')
                ->with('error', 'Akun Google ini sudah terhubung dengan akun lain.');
        }

        SocialAccount::firstOrCreate([
            'user_id' => $currentUser->id,
            'provider' => 'google',
            'provider_user_id' => $googleUser->getId(),
        ], [
            'provider_email' => $googleEmail,
            'provider_email_verified' => true,
        ]);

        if (! $currentUser->avatar_url && $googleUser->getAvatar()) {
            $currentUser->update(['avatar_url' => $googleUser->getAvatar()]);
        }

        return redirect()->route('member.profile.security')
            ->with('toast_success', 'Akun Google berhasil dihubungkan.');
    }

    /**
     * Kirim email verifikasi satu kali (dibatasi 2 menit per pengguna agar tidak dobel/spam).
     */
    private function sendVerificationOnce(User $user): void
    {
        $key = 'verification-auto-sent:' . $user->id;

        if (! Cache::add($key, true, now()->addMinutes(2))) {
            return;
        }

        try {
            $user->sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            Cache::forget($key);
            Log::error('Gagal mengirim email verifikasi otomatis (Google)', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}

<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Models\User;
use App\Support\SafeRedirect;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(
            \Laravel\Fortify\Contracts\LoginResponse::class,
            \App\Http\Responses\LoginResponse::class
        );

        $this->app->singleton(
            \Laravel\Fortify\Contracts\RegisterResponse::class,
            \App\Http\Responses\RegisterResponse::class
        );

        $this->app->singleton(
            \Laravel\Fortify\Contracts\LogoutResponse::class,
            \App\Http\Responses\LogoutResponse::class
        );
    }

    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        // Custom authentication: check is_active & nullable password (Google OAuth)
        Fortify::authenticateUsing(function (Request $request) {
            $user = User::where('email', strtolower(trim((string) $request->email)))->first();

            if ($user && filled($user->password) && Hash::check($request->password, $user->password)) {
                if (! $user->is_active) {
                    return null;
                }

                $user->update(['last_login_at' => now()]);

                return $user;
            }

            return null;
        });

        // Localized & branded auth emails (Bahasa Indonesia, unified layout + plain text)
        ResetPassword::toMailUsing(function (object $notifiable, string $token) {
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));

            $expireMinutes = (int) config('auth.passwords.' . config('auth.defaults.passwords') . '.expire', 60);
            $userName = (string) ($notifiable->name ?? 'Tamu');
            $dispatcher = app(\App\Services\EmailDispatcher::class);

            $mail = (new MailMessage)
                ->from((string) config('mail.from.address'), $dispatcher->fromName())
                ->subject('Atur ulang kata sandi')
                ->view(['mail.reset-password', 'mail.text.reset-password'], [
                    'property' => \App\Support\MailContext::property(),
                    'userName' => $userName,
                    'firstName' => \App\Support\MailContext::firstName($userName),
                    'url' => $url,
                    'expireMinutes' => $expireMinutes,
                    'preheader' => "Tautan atur ulang kata sandi berlaku {$expireMinutes} menit.",
                ]);

            if ($replyTo = $dispatcher->replyToAddress()) {
                $mail->replyTo($replyTo, $dispatcher->fromName());
            }

            return $mail;
        });

        VerifyEmail::toMailUsing(function (object $notifiable, string $url) {
            $userName = (string) ($notifiable->name ?? 'Tamu');
            $dispatcher = app(\App\Services\EmailDispatcher::class);

            $mail = (new MailMessage)
                ->from((string) config('mail.from.address'), $dispatcher->fromName())
                ->subject('Verifikasi alamat email')
                ->view(['mail.verify-email', 'mail.text.verify-email'], [
                    'property' => \App\Support\MailContext::property(),
                    'userName' => $userName,
                    'firstName' => \App\Support\MailContext::firstName($userName),
                    'url' => $url,
                    'preheader' => 'Konfirmasi alamat email Anda agar akun siap digunakan.',
                ]);

            if ($replyTo = $dispatcher->replyToAddress()) {
                $mail->replyTo($replyTo, $dispatcher->fromName());
            }

            return $mail;
        });

        // Views
        Fortify::loginView(function (Request $request) {
            SafeRedirect::rememberIntended($request);

            return view('auth.login');
        });
        Fortify::registerView(fn () => view('auth.register'));
        Fortify::requestPasswordResetLinkView(fn () => view('auth.forgot-password'));
        Fortify::resetPasswordView(fn (Request $request) => view('auth.reset-password', ['request' => $request]));
        Fortify::verifyEmailView(fn () => view('auth.verify-email'));

        // Rate limiting
        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(
                Str::lower($request->input(Fortify::username())) . '|' . $request->ip()
            );

            return Limit::perMinute(5)->by($throttleKey);
        });
    }
}

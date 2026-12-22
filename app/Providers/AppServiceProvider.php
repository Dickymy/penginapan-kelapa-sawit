<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Configure trusted reverse proxies AFTER config/.env is loaded (works with config:cache too)
        $trustedProxiesConfig = trim((string) config('security.trusted_proxies', '127.0.0.1,::1'));
        if ($trustedProxiesConfig === '*') {
            TrustProxies::at('*');
        } else {
            $trustedProxies = array_values(array_filter(array_map('trim', explode(',', $trustedProxiesConfig))));
            if (! empty($trustedProxies)) {
                TrustProxies::at($trustedProxies);
            }
        }

        // Enforce HTTPS URLs in production when APP_URL uses https:// (prevents mixed-content & CSP form-action blocks)
        if ($this->app->isProduction() && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Password::defaults(function () {
            $rule = Password::min(8)
                ->mixedCase()
                ->numbers();

            return app()->environment('testing') ? $rule : $rule->uncompromised();
        });

        // Rate limiters for booking-related actions
        RateLimiter::for('booking-verify', function (Request $request) {
            return Limit::perMinute(10)
                ->by($request->ip())
                ->response(function () {
                    return back()->with('error', 'Terlalu banyak percobaan. Silakan tunggu sebentar lalu coba lagi.');
                });
        });

        RateLimiter::for('booking-store', function (Request $request) {
            return Limit::perMinute(5)
                ->by(optional($request->user())->id ?: $request->ip())
                ->response(function () {
                    return back()->with('error', 'Terlalu banyak percobaan. Silakan tunggu sebentar lalu coba lagi.');
                });
        });

        RateLimiter::for('payment-initiate', function (Request $request) {
            return Limit::perMinute(10)
                ->by($request->ip())
                ->response(function () {
                    return back()->with('error', 'Terlalu banyak percobaan. Silakan tunggu sebentar lalu coba lagi.');
                });
        });

        RateLimiter::for('guest-booking-access', function (Request $request) {
            return Limit::perMinute(20)
                ->by($request->ip())
                ->response(function () {
                    return back()->with('error', 'Terlalu banyak permintaan. Silakan tunggu sebentar lalu coba lagi.');
                });
        });

        RateLimiter::for('member-claim', function (Request $request) {
            return Limit::perMinute(10)
                ->by((optional($request->user())->id ?: 'guest') . '|' . $request->ip())
                ->response(function () {
                    return back()->with('error', 'Terlalu banyak percobaan klaim booking. Silakan tunggu sebentar.');
                });
        });

        RateLimiter::for('admin-login', function (Request $request) {
            $email = strtolower(trim((string) $request->input('email', '')));

            return [
                Limit::perMinute(5)
                    ->by($email . '|' . $request->ip())
                    ->response(function () {
                        return back()->with('error', 'Terlalu banyak percobaan masuk. Silakan tunggu sebentar lalu coba lagi.');
                    }),
                Limit::perMinute(15)
                    ->by('ip|' . $request->ip())
                    ->response(function () {
                        return back()->with('error', 'Terlalu banyak percobaan masuk dari perangkat ini. Coba lagi nanti.');
                    }),
            ];
        });

        RateLimiter::for('admin-2fa', function (Request $request) {
            $adminId = auth('admin')->id() ?: 'guest';

            return Limit::perMinute(5)
                ->by($adminId . '|' . $request->ip())
                ->response(function () {
                    return back()->with('error', 'Terlalu banyak percobaan verifikasi 2FA. Tunggu 1 menit lalu coba lagi.');
                });
        });

        View::composer('layouts.member', function (\Illuminate\View\View $view) {
            $view->with('memberNavBadges', \App\Support\MemberNavBadges::for(auth()->user()));
        });
    }
}

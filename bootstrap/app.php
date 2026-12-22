<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->append(\App\Http\Middleware\SetCacheHeaders::class);
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);

        $middleware->alias([
            'admin.idle' => \App\Http\Middleware\AdminIdleTimeout::class,
            'admin.2fa' => \App\Http\Middleware\EnsureAdminTwoFactorVerified::class,
            'member.tab' => \App\Http\Middleware\MemberTabResponseHeaders::class,
        ]);

        $middleware->redirectGuestsTo(function ($request) {
            if ($request->is('admin', 'admin/*') || $request->routeIs('admin.*')) {
                return route('admin.login');
            }

            return route('login');
        });

        $middleware->redirectUsersTo(function ($request) {
            if ($request->is('admin', 'admin/*') || $request->routeIs('admin.*')) {
                return route('admin.dashboard');
            }

            return route('member.dashboard');
        });
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();

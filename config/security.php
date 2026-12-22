<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Trusted Reverse Proxies
    |--------------------------------------------------------------------------
    | Comma-separated IP/CIDR list in TRUSTED_PROXIES env.
    | Defaults to localhost (127.0.0.1, ::1) for local Cloudflare Tunnel / Nginx.
    */
    'trusted_proxies' => env('TRUSTED_PROXIES', '127.0.0.1,::1'),

    /*
    |--------------------------------------------------------------------------
    | Content Security Policy Mode
    |--------------------------------------------------------------------------
    | 'enforce' | 'report-only' | 'off'
    */
    'csp_mode' => env('SECURITY_CSP_MODE', 'enforce'),

    /*
    |--------------------------------------------------------------------------
    | Admin Security Policies
    |--------------------------------------------------------------------------
    */
    'admin_require_2fa' => (bool) env('ADMIN_REQUIRE_2FA', true),
    'admin_idle_timeout_minutes' => (int) env('ADMIN_IDLE_TIMEOUT_MINUTES', 30),
    'admin_max_login_attempts' => (int) env('ADMIN_MAX_LOGIN_ATTEMPTS', 5),
    'admin_lockout_minutes' => (int) env('ADMIN_LOCKOUT_MINUTES', 15),
    'admin_min_password_length' => (int) env('ADMIN_MIN_PASSWORD_LENGTH', 12),
];

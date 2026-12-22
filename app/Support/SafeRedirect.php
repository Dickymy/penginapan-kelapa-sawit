<?php

namespace App\Support;

use Illuminate\Http\Request;

class SafeRedirect
{
    /**
     * Prefixes that should never be stored as an intended post-login target.
     *
     * @var array<int, string>
     */
    private const BLOCKED_PREFIXES = [
        '/login',
        '/register',
        '/logout',
        '/forgot-password',
        '/reset-password',
        '/email/verify',
        '/auth/google',
        '/admin',
        '/webhook',
    ];

    /**
     * Sanitize a redirect target so only safe internal relative paths are accepted.
     */
    public static function sanitize(?string $target): ?string
    {
        if ($target === null) {
            return null;
        }

        $target = trim($target);

        if ($target === '' || ! str_starts_with($target, '/') || str_starts_with($target, '//')) {
            return null;
        }

        if (str_contains($target, '\\') || preg_match('/[\x00-\x1F\x7F]/', $target) === 1) {
            return null;
        }

        $parsed = parse_url($target);

        if ($parsed === false) {
            return null;
        }

        if (isset($parsed['scheme']) || isset($parsed['host']) || isset($parsed['user']) || isset($parsed['pass']) || isset($parsed['port'])) {
            return null;
        }

        $path = $parsed['path'] ?? '';

        if ($path === '' || ! str_starts_with($path, '/') || str_starts_with($path, '//')) {
            return null;
        }

        $normalizedPath = strtolower(rtrim($path, '/')) ?: '/';

        foreach (self::BLOCKED_PREFIXES as $prefix) {
            if ($normalizedPath === $prefix || str_starts_with($normalizedPath, $prefix . '/')) {
                return null;
            }
        }

        $result = $path;

        if (isset($parsed['query']) && $parsed['query'] !== '') {
            $result .= '?' . $parsed['query'];
        }

        if (isset($parsed['fragment']) && $parsed['fragment'] !== '') {
            $result .= '#' . $parsed['fragment'];
        }

        return $result;
    }

    /**
     * Store a safe query-string `redirect` target into session's intended URL.
     */
    public static function rememberIntended(Request $request): void
    {
        $raw = $request->query('redirect');

        if (! is_string($raw)) {
            return;
        }

        $safeTarget = self::sanitize($raw);

        if ($safeTarget !== null) {
            redirect()->setIntendedUrl($safeTarget);
        }
    }

    /**
     * Default destination after member login when no intended URL exists.
     */
    public static function defaultMemberHome(): string
    {
        return route('member.dashboard');
    }
}

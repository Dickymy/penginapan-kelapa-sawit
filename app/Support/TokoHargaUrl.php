<?php

namespace App\Support;

final class TokoHargaUrl
{
    public static function isConfigured(): bool
    {
        return self::baseUrl() !== '';
    }

    public static function baseUrl(): string
    {
        return trim((string) config('services.toko.harga_url', ''));
    }

    /**
     * Build external URL to Toko Sembako Arkhan price list with explicit
     * `?dari=penginapan` marker so the store page knows to show the back button
     * even when links use `rel="noopener noreferrer"`.
     */
    public static function url(?string $kategori = null): string
    {
        $base = self::baseUrl();
        if ($base === '') {
            return '';
        }

        $parts = parse_url($base);
        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return '';
        }

        $query = [];
        if (!empty($parts['query'])) {
            parse_str($parts['query'], $query);
        }

        $kat = $kategori !== null ? trim($kategori) : '';
        if ($kat !== '') {
            $query['k'] = $kat;
        }
        $query['dari'] = 'penginapan';

        $scheme = $parts['scheme'];
        $host   = $parts['host'];
        $port   = isset($parts['port']) ? ':' . $parts['port'] : '';
        $path   = isset($parts['path']) && $parts['path'] !== '' ? $parts['path'] : '/';

        return $scheme . '://' . $host . $port . $path . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }
}

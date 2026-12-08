<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

class PublicMediaUrl
{
    /**
     * Resolve a public media URL safely across storage/app/public (/storage/...)
     * and legacy files placed directly under public/.
     */
    public static function url(?string $path): string
    {
        if (empty($path)) {
            return '';
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        $normalized = ltrim($path, '/');
        $disk = Storage::disk('public');

        if (config('filesystems.disks.public.driver', 'local') === 'local') {
            if ($disk->exists($normalized)) {
                return $disk->url($normalized);
            }

            if (is_file(public_path($normalized))) {
                return '/' . $normalized;
            }
        }

        return $disk->url($normalized);
    }
}

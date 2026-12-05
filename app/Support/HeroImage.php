<?php

namespace App\Support;

use App\Models\Gallery;
use App\Models\RoomImage;
use App\Models\RoomType;
use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

class HeroImage
{
    /**
     * Allowed focal point presets mapped to CSS object-position values.
     *
     * @var array<string, array{label: string, position: string}>
     */
    public const FOCAL_POINTS = [
        'left top' => ['label' => 'Kiri Atas', 'position' => '20% 20%'],
        'top' => ['label' => 'Atas', 'position' => '50% 20%'],
        'right top' => ['label' => 'Kanan Atas', 'position' => '80% 20%'],
        'left' => ['label' => 'Kiri', 'position' => '20% 50%'],
        'center' => ['label' => 'Tengah', 'position' => '50% 50%'],
        'right' => ['label' => 'Kanan', 'position' => '80% 50%'],
        'left bottom' => ['label' => 'Kiri Bawah', 'position' => '20% 80%'],
        'bottom' => ['label' => 'Bawah', 'position' => '50% 80%'],
        'right bottom' => ['label' => 'Kanan Bawah', 'position' => '80% 80%'],
    ];

    public const SOURCES = ['auto', 'room_image', 'upload', 'none'];

    public static function normalizeFocus(?string $focus): string
    {
        $key = trim((string) $focus);

        return isset(self::FOCAL_POINTS[$key]) ? $key : 'center';
    }

    public static function focusCss(?string $focus): string
    {
        $key = self::normalizeFocus($focus);

        return self::FOCAL_POINTS[$key]['position'];
    }

    /**
     * Normalize raw setting value (array, JSON string, or single path) into variant paths.
     *
     * @return array{original: string, large: string, medium: string, thumb: string}|null
     */
    public static function parsePaths(mixed $raw): ?array
    {
        if (empty($raw)) {
            return null;
        }

        if (is_string($raw)) {
            $trimmed = trim($raw);
            if ($trimmed === '') {
                return null;
            }

            if (str_starts_with($trimmed, '{')) {
                $decoded = json_decode($trimmed, true);
                if (is_array($decoded)) {
                    $raw = $decoded;
                } else {
                    return null;
                }
            } else {
                if (! self::isSafeStoragePath($trimmed)) {
                    return null;
                }

                return [
                    'original' => $trimmed,
                    'large' => $trimmed,
                    'medium' => $trimmed,
                    'thumb' => $trimmed,
                ];
            }
        }

        if (! is_array($raw)) {
            return null;
        }

        $clean = [];
        foreach (['original', 'large', 'medium', 'thumb'] as $key) {
            if (! empty($raw[$key]) && is_string($raw[$key]) && self::isSafeStoragePath($raw[$key])) {
                $clean[$key] = $raw[$key];
            }
        }

        $primary = $clean['large'] ?? $clean['original'] ?? $clean['medium'] ?? $clean['thumb'] ?? null;
        if (! $primary) {
            return null;
        }

        return [
            'original' => $clean['original'] ?? $primary,
            'large' => $clean['large'] ?? $primary,
            'medium' => $clean['medium'] ?? $primary,
            'thumb' => $clean['thumb'] ?? $primary,
        ];
    }

    /**
     * Resolve the photo banner strictly for the Rooms page (/kamar).
     *
     * @return array{src: string, srcset: string, thumb_url: string, medium_url: string, large_url: string, alt: string, focus: string, object_position: string, source: string, room_image_id: int|null, paths?: array<string, string>}|null
     */
    public static function roomsBanner(): ?array
    {
        $source = (string) Setting::get('general', 'hero_source', '');
        $focus = self::normalizeFocus((string) Setting::get('general', 'hero_image_focus', 'center'));
        $propertyName = (string) Setting::get('general', 'property_name', 'Penginapan Kelapa Sawit');
        $customAlt = trim((string) Setting::get('general', 'hero_image_alt', ''));
        $defaultAlt = $customAlt !== '' ? $customAlt : 'Pilihan kamar di ' . $propertyName;

        if ($source === 'none') {
            return null;
        }

        if ($source === 'room_image') {
            $roomImageId = (int) Setting::get('general', 'hero_room_image_id', 0);
            $resolved = self::fromRoomImageId($roomImageId, $customAlt ?: null, $focus);
            if ($resolved) {
                return $resolved;
            }
        }

        if ($source === 'upload' || $source === '' || $source === 'auto') {
            $paths = self::parsePaths(Setting::get('general', 'hero_image'));
            if ($paths) {
                return self::fromStoragePaths($paths, $defaultAlt, $focus, 'upload');
            }
        }

        if ($source === '' || $source === 'auto' || $source === 'room_image') {
            $autoRoomImage = self::firstActiveRoomCover();
            if ($autoRoomImage) {
                return self::formatRoomImage($autoRoomImage, $customAlt ?: null, $focus, 'auto');
            }
        }

        return null;
    }

    /**
     * Alias of roomsBanner() for Admin Settings preview.
     *
     * @return array<string, mixed>|null
     */
    public static function current(): ?array
    {
        return self::roomsBanner();
    }

    /**
     * Resolve the Open Graph / Twitter share image URL using real property assets only.
     */
    public static function ogImageUrl(): string
    {
        $banner = self::roomsBanner();
        if ($banner) {
            return url($banner['large_url']);
        }

        try {
            $roomCover = self::firstActiveRoomCover();
            if ($roomCover) {
                return url($roomCover->large_url);
            }

            $firstGallery = Gallery::active()->ordered()->first();
            if ($firstGallery) {
                return url($firstGallery->large_url);
            }
        } catch (\Throwable) {
            // Ignore database errors when rendering isolated error views
        }

        return asset('images/logo.png');
    }

    /**
     * Ensure custom uploaded storage path stays inside settings/ without directory traversal.
     */
    public static function isSafeStoragePath(string $path): bool
    {
        $normalized = str_replace('\\', '/', trim($path));

        if ($normalized === '' || str_contains($normalized, '..') || str_starts_with($normalized, '/')) {
            return false;
        }

        return str_starts_with($normalized, 'settings/');
    }

    /**
     * @param  array{original: string, large: string, medium: string, thumb: string}  $paths
     * @return array<string, mixed>
     */
    private static function fromStoragePaths(array $paths, string $alt, string $focus, string $source): array
    {
        $disk = Storage::disk('public');
        $largeUrl = $disk->url($paths['large']);
        $mediumUrl = $disk->url($paths['medium']);
        $thumbUrl = $disk->url($paths['thumb']);

        $srcsetParts = array_unique([
            "{$thumbUrl} 480w",
            "{$mediumUrl} 960w",
            "{$largeUrl} 1920w",
        ]);

        return [
            'src' => $largeUrl,
            'srcset' => implode(', ', $srcsetParts),
            'thumb_url' => $thumbUrl,
            'medium_url' => $mediumUrl,
            'large_url' => $largeUrl,
            'alt' => $alt,
            'focus' => $focus,
            'object_position' => self::focusCss($focus),
            'source' => $source,
            'room_image_id' => null,
            'paths' => $paths,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function fromRoomImageId(int $roomImageId, ?string $overrideAlt, string $focus): ?array
    {
        if ($roomImageId <= 0) {
            return null;
        }

        try {
            $roomImage = RoomImage::with('roomType')->find($roomImageId);
            if (! $roomImage) {
                return null;
            }

            return self::formatRoomImage($roomImage, $overrideAlt, $focus, 'room_image');
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function formatRoomImage(RoomImage $roomImage, ?string $overrideAlt, string $focus, string $source): array
    {
        $largeUrl = $roomImage->large_url;
        $mediumUrl = $roomImage->medium_url;
        $thumbUrl = $roomImage->thumb_url;

        $roomName = $roomImage->roomType?->name;
        $defaultAlt = $roomImage->alt_text ?: ($roomName ? "Kamar {$roomName} — Penginapan Kelapa Sawit" : 'Penginapan Kelapa Sawit');

        $srcsetParts = array_unique([
            "{$thumbUrl} 480w",
            "{$mediumUrl} 960w",
            "{$largeUrl} 1920w",
        ]);

        return [
            'src' => $largeUrl,
            'srcset' => implode(', ', $srcsetParts),
            'thumb_url' => $thumbUrl,
            'medium_url' => $mediumUrl,
            'large_url' => $largeUrl,
            'alt' => $overrideAlt ?: $defaultAlt,
            'focus' => $focus,
            'object_position' => self::focusCss($focus),
            'source' => $source,
            'room_image_id' => $roomImage->id,
        ];
    }

    private static function firstActiveRoomCover(): ?RoomImage
    {
        try {
            $roomTypes = RoomType::active()->ordered()->with('images')->get();
            foreach ($roomTypes as $type) {
                $cover = $type->cover_image;
                if ($cover) {
                    $cover->setRelation('roomType', $type);

                    return $cover;
                }
            }

            return RoomImage::with('roomType')->orderByDesc('is_cover')->orderBy('sort_order')->first();
        } catch (\Throwable) {
            return null;
        }
    }
}

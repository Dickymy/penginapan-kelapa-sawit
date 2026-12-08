<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Drivers\Imagick\Driver as ImagickDriver;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface;

class ImageUploadService
{
    private ImageManager $manager;

    private ?ImageManager $fallbackManager = null;

    public function __construct()
    {
        $driver = config('image.driver', 'gd');

        if ($driver === 'imagick' && extension_loaded('imagick')) {
            $this->manager = new ImageManager(new ImagickDriver());
            if (extension_loaded('gd')) {
                $this->fallbackManager = new ImageManager(new GdDriver());
            }
        } else {
            $this->manager = new ImageManager(new GdDriver());
            if (extension_loaded('imagick')) {
                $this->fallbackManager = new ImageManager(new ImagickDriver());
            }
        }
    }

    /**
     * Upload, validate, optimize and create variants of an image.
     *
     * For backward compatibility, calling code uses the 'large' path as the main path.
     */
    public function upload(UploadedFile $file, string $directory): string
    {
        $this->validate($file);
        $result = $this->processAndStore($file, $directory);

        return $result['large'] ?? $result['original'];
    }

    /**
     * Upload with all variants returned.
     *
     * @return array{original: string, large: string, medium: string, thumb: string}
     */
    public function uploadWithVariants(UploadedFile $file, string $directory): array
    {
        $this->validate($file);

        return $this->processAndStore($file, $directory);
    }

    /**
     * Delete an image and all its variants from storage.
     */
    public function delete(string $path): void
    {
        $disk = Storage::disk('public');

        if ($disk->exists($path)) {
            $disk->delete($path);
        }

        $pathInfo = pathinfo($path);
        $rawName = $pathInfo['filename'] ?? '';
        $dir = $pathInfo['dirname'] ?? '';

        if ($rawName === '') {
            return;
        }

        // Normalize base name if path already has a variant suffix (_thumb, _medium, _large, _original)
        $variantNames = array_merge(array_keys(config('image.variants', [])), ['original']);
        $suffixPattern = '/_(' . implode('|', array_map('preg_quote', $variantNames)) . ')$/';
        $baseName = preg_replace($suffixPattern, '', $rawName) ?: $rawName;
        $prefix = ($dir !== '' && $dir !== '.') ? $dir . '/' : '';

        // Delete base file (without variant suffix)
        foreach (['webp', 'jpg', 'jpeg', 'png'] as $ext) {
            $basePath = $prefix . $baseName . '.' . $ext;
            if ($disk->exists($basePath)) {
                $disk->delete($basePath);
            }
        }

        // Delete all variant files
        foreach ($variantNames as $variant) {
            foreach (['webp', 'jpg', 'jpeg', 'png'] as $ext) {
                $variantPath = $prefix . $baseName . '_' . $variant . '.' . $ext;
                if ($disk->exists($variantPath)) {
                    $disk->delete($variantPath);
                }
            }
        }
    }

    /**
     * Delete all variant files for a given base path.
     */
    public function deleteVariants(string $basePath): void
    {
        $this->delete($basePath);
    }

    /**
     * Validate an uploaded file.
     *
     * @throws \InvalidArgumentException
     */
    private function validate(UploadedFile $file): void
    {
        if (! $file->isValid()) {
            throw new \InvalidArgumentException(
                'File gagal diterima server. Kemungkinan ukuran file melebihi batas server atau koneksi terputus.'
            );
        }

        $maxBytes = config('image.upload_max_mb', 15) * 1024 * 1024;
        $allowedMimes = config('image.allowed_mimes', ['image/jpeg', 'image/png', 'image/webp']);

        $actualMime = $file->getMimeType();
        if (! in_array($actualMime, $allowedMimes, true)) {
            throw new \InvalidArgumentException(
                'Format gambar tidak didukung. Gunakan JPG, PNG, WebP, GIF, atau AVIF.'
            );
        }

        if ($file->getSize() > $maxBytes) {
            $maxMb = config('image.upload_max_mb', 15);
            throw new \InvalidArgumentException(
                "Ukuran file terlalu besar. Maksimum {$maxMb} MB."
            );
        }

        if (! $this->isValidImage($file)) {
            throw new \InvalidArgumentException(
                'File rusak atau bukan gambar yang valid.'
            );
        }
    }

    /**
     * Check if a file is actually a valid image (not just by extension).
     */
    private function isValidImage(UploadedFile $file): bool
    {
        try {
            $imageInfo = @getimagesize($file->getPathname());

            if ($imageInfo !== false && $imageInfo[0] > 0 && $imageInfo[1] > 0) {
                return true;
            }

            // Fallback check via Imagick for formats getimagesize may not recognize (e.g. AVIF)
            if (extension_loaded('imagick')) {
                $im = new \Imagick();
                $im->pingImage($file->getPathname());
                $valid = $im->getImageWidth() > 0 && $im->getImageHeight() > 0;
                $im->clear();

                return $valid;
            }

            return false;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Read image once with automatic driver fallback (GD <-> Imagick).
     */
    private function readImage(string $pathname): ImageInterface
    {
        try {
            return $this->manager->read($pathname);
        } catch (\Throwable $primaryError) {
            if ($this->fallbackManager !== null) {
                Log::warning('Primary image driver failed, retrying with fallback driver', [
                    'error' => $primaryError->getMessage(),
                ]);

                return $this->fallbackManager->read($pathname);
            }

            throw $primaryError;
        }
    }

    /**
     * Process image: read once, fix EXIF orientation, progressively downscale, compress, and store variants.
     *
     * @return array<string, string> Map of variant name to storage path
     */
    private function processAndStore(UploadedFile $file, string $directory): array
    {
        $baseName = Str::random(40);
        $outputFormat = config('image.output_format', 'webp');
        $disk = Storage::disk('public');
        $paths = [];

        try {
            // Read once (Intervention Image v3 auto-orients based on EXIF by default)
            $image = $this->readImage($file->getPathname());

            // 1. Save "original" (capped at max_width x max_height, high quality)
            $maxWidth = (int) config('image.max_width', 2560);
            $maxHeight = (int) config('image.max_height', 1920);
            $fullQuality = (int) config('image.full_quality', 82);

            if ($image->width() > $maxWidth || $image->height() > $maxHeight) {
                $image->scaleDown(width: $maxWidth, height: $maxHeight);
            }

            $fullEncoded = $this->encode($image, $outputFormat, $fullQuality);
            $fullPath = $directory . '/' . $baseName . '.' . $fullEncoded['ext'];
            $disk->put($fullPath, $fullEncoded['data']);
            $paths['original'] = $fullPath;

            // 2. Progressively downscale from largest variant to smallest (saves ~75% RAM & CPU)
            $variants = config('image.variants', [
                'thumb' => ['width' => 480, 'height' => 360, 'quality' => 78],
                'medium' => ['width' => 960, 'height' => 720, 'quality' => 82],
                'large' => ['width' => 1920, 'height' => 1440, 'quality' => 82],
            ]);

            uasort($variants, fn (array $a, array $b) => ($b['width'] * $b['height']) <=> ($a['width'] * $a['height']));

            foreach ($variants as $variantName => $config) {
                $maxW = (int) $config['width'];
                $maxH = (int) $config['height'];
                $quality = (int) ($config['quality'] ?? 82);

                if ($image->width() > $maxW || $image->height() > $maxH) {
                    $image->scaleDown(width: $maxW, height: $maxH);
                }

                $encoded = $this->encode($image, $outputFormat, $quality);
                $variantPath = $directory . '/' . $baseName . '_' . $variantName . '.' . $encoded['ext'];
                $disk->put($variantPath, $encoded['data']);
                $paths[$variantName] = $variantPath;
            }

            return $paths;
        } catch (\Throwable $e) {
            foreach ($paths as $path) {
                if ($disk->exists($path)) {
                    $disk->delete($path);
                }
            }

            Log::error('Image processing failed', [
                'file' => $file->getClientOriginalName(),
                'mime' => $file->getMimeType(),
                'size' => $file->getSize(),
                'error' => $e->getMessage(),
            ]);

            throw new \InvalidArgumentException(
                'Foto gagal diproses. Pastikan file tidak rusak lalu coba lagi.'
            );
        }
    }

    /**
     * Encode image to the specified format, returning both encoded bytes and matching file extension.
     *
     * @return array{data: string, ext: string}
     */
    private function encode(ImageInterface $image, string $format, int $quality): array
    {
        if ($format === 'webp') {
            try {
                return [
                    'data' => $image->toWebp($quality)->toString(),
                    'ext' => 'webp',
                ];
            } catch (\Throwable) {
                // Fallback to JPEG with accurate .jpg extension
            }
        }

        return [
            'data' => $image->toJpeg($quality)->toString(),
            'ext' => 'jpg',
        ];
    }
}

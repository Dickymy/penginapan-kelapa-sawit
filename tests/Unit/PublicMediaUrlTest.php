<?php

namespace Tests\Unit;

use App\Support\PublicMediaUrl;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicMediaUrlTest extends TestCase
{
    private string $tempRoot;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempRoot = sys_get_temp_dir() . '/pks-public-media-test-' . uniqid();
        File::ensureDirectoryExists($this->tempRoot);

        config([
            'filesystems.disks.public.driver' => 'local',
            'filesystems.disks.public.root' => $this->tempRoot,
            'filesystems.disks.public.url' => '/storage',
        ]);
        Storage::forgetDisk('public');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tempRoot);
        Storage::forgetDisk('public');

        parent::tearDown();
    }

    public function test_returns_empty_string_for_null_or_empty_path(): void
    {
        $this->assertSame('', PublicMediaUrl::url(null));
        $this->assertSame('', PublicMediaUrl::url(''));
    }

    public function test_returns_absolute_http_url_unchanged(): void
    {
        $url = 'https://cdn.example.com/photo.webp';
        $this->assertSame($url, PublicMediaUrl::url($url));
    }

    public function test_resolves_storage_public_file_with_storage_prefix(): void
    {
        Storage::disk('public')->put('nearby-places/sample.webp', 'fake-image');

        $resolved = PublicMediaUrl::url('nearby-places/sample.webp');
        $this->assertSame('/storage/nearby-places/sample.webp', $resolved);
    }

    public function test_falls_back_to_legacy_public_file_when_missing_in_storage(): void
    {
        $resolved = PublicMediaUrl::url('images/logo.webp');
        $this->assertSame('/images/logo.webp', $resolved);
    }
}

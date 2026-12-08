<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Services\ImageUploadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminImageUploadTest extends TestCase
{
    use RefreshDatabase;

    private string $tempDiskRoot;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tempDiskRoot = sys_get_temp_dir() . '/pks-upload-test-' . uniqid();
        mkdir($this->tempDiskRoot, 0775, true);
        Storage::set('public', Storage::build([
            'driver' => 'local',
            'root' => $this->tempDiskRoot,
            'url' => '/storage',
            'visibility' => 'public',
        ]));
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tempDiskRoot)) {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($this->tempDiskRoot, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST
            );
            foreach ($iterator as $file) {
                $file->isDir() ? @rmdir($file->getPathname()) : @unlink($file->getPathname());
            }
            @rmdir($this->tempDiskRoot);
        }

        parent::tearDown();
    }

    public function test_guest_cannot_upload_image(): void
    {
        $response = $this->postJson(route('admin.upload.image'), [
            'file' => UploadedFile::fake()->image('photo.jpg', 800, 600),
            'directory' => 'nearby-places',
        ]);

        $response->assertStatus(401);
    }

    public function test_admin_can_upload_and_auto_compress_single_image(): void
    {
        $admin = Admin::factory()->create();

        $file = UploadedFile::fake()->image('produk.jpg', 2400, 1600);

        $response = $this->actingAs($admin, 'admin')
            ->postJson(route('admin.upload.image'), [
                'file' => $file,
                'directory' => 'nearby-places',
                'client_original_size' => 3500000,
            ]);

        $response->assertOk()
            ->assertJson(['success' => true])
            ->assertJsonStructure(['path', 'url', 'size', 'size_formatted', 'savings_percent']);

        $path = $response->json('path');
        $this->assertStringStartsWith('nearby-places/', $path);
        $this->assertStringEndsWith('.webp', $path);
        Storage::disk('public')->assertExists($path);
        $this->assertGreaterThan(0, $response->json('savings_percent'));
    }

    public function test_admin_can_upload_with_all_variants_and_delete_cleans_all(): void
    {
        $admin = Admin::factory()->create();

        $file = UploadedFile::fake()->image('kamar.png', 2200, 1500);

        $response = $this->actingAs($admin, 'admin')
            ->postJson(route('admin.upload.image'), [
                'file' => $file,
                'directory' => 'galleries',
                'variants' => 1,
            ]);

        $response->assertOk()
            ->assertJson(['success' => true]);

        $paths = $response->json('paths');
        $this->assertArrayHasKey('original', $paths);
        $this->assertArrayHasKey('large', $paths);
        $this->assertArrayHasKey('medium', $paths);
        $this->assertArrayHasKey('thumb', $paths);

        foreach ($paths as $variantPath) {
            Storage::disk('public')->assertExists($variantPath);
        }

        // Deleting via the _large path must clean up all sibling variants including original/medium/thumb
        app(ImageUploadService::class)->delete($paths['large']);

        foreach ($paths as $variantPath) {
            Storage::disk('public')->assertMissing($variantPath);
        }
    }

    public function test_rejects_invalid_directory_and_non_image_file(): void
    {
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')
            ->postJson(route('admin.upload.image'), [
                'file' => UploadedFile::fake()->image('test.jpg', 400, 300),
                'directory' => '../etc',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('directory');

        $this->actingAs($admin, 'admin')
            ->postJson(route('admin.upload.image'), [
                'file' => UploadedFile::fake()->create('script.txt', 10, 'text/plain'),
                'directory' => 'galleries',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('file');
    }
}

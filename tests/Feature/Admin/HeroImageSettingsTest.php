<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\RoomImage;
use App\Models\RoomType;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HeroImageSettingsTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'name' => 'Admin Penginapan',
            'email' => 'admin-hero@example.com',
            'password' => bcrypt('password123'),
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_upload_rooms_banner_and_only_rooms_page_displays_it(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->image('kamar-utama.jpg', 1600, 900);

        $response = $this->actingAs($this->admin, 'admin')
            ->put(route('admin.settings.update', 'general'), [
                'property_name' => 'Penginapan Kelapa Sawit',
                'hero_image_alt' => 'Banner Kamar Penginapan Kelapa Sawit',
                'hero_image_focus' => 'top',
                'hero_image_file' => $file,
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $stored = Setting::get('general', 'hero_image');
        $this->assertIsArray($stored);
        $this->assertArrayHasKey('large', $stored);
        $this->assertStringStartsWith('settings/', $stored['large']);
        Storage::disk('public')->assertExists($stored['large']);

        // Rooms page (/kamar) displays the uploaded photo banner with focal point
        $roomsResponse = $this->get(route('rooms.index'));
        $roomsResponse->assertOk();
        $roomsResponse->assertSee('Banner Kamar Penginapan Kelapa Sawit');
        $roomsResponse->assertSee('fetchpriority="high"', false);
        $roomsResponse->assertSee('object-position: 50% 20%;', false);
        $roomsResponse->assertSee($stored['large'], false);

        // Homepage and other inner pages must NOT render the image banner header (header-depth-bg)
        $this->get(route('home'))->assertOk()->assertDontSee('header-depth-bg', false);
        $this->get(route('about'))->assertOk()->assertDontSee('header-depth-bg', false)->assertSee('bg-sand-100', false);
        $this->get(route('location'))->assertOk()->assertDontSee('header-depth-bg', false)->assertSee('bg-sand-100', false);
        $this->get(route('faq'))->assertOk()->assertDontSee('header-depth-bg', false)->assertSee('bg-sand-100', false);
        $this->get(route('gallery'))->assertOk()->assertDontSee('header-depth-bg', false)->assertSee('bg-sand-100', false);
    }

    public function test_admin_can_select_room_type_photo_strictly_for_rooms_page_banner(): void
    {
        Storage::fake('public');

        $deluxe = RoomType::create([
            'name' => 'Deluxe Desa',
            'slug' => 'deluxe-desa',
            'capacity' => 2,
            'bed_count' => 1,
            'base_price' => 300000,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        Storage::disk('public')->put('room-images/deluxe-1_large.webp', 'fake-image-1');
        Storage::disk('public')->put('room-images/deluxe-2_large.webp', 'fake-image-2');

        RoomImage::create([
            'room_type_id' => $deluxe->id,
            'path' => 'room-images/deluxe-1_large.webp',
            'thumb_path' => 'room-images/deluxe-1_large.webp',
            'medium_path' => 'room-images/deluxe-1_large.webp',
            'large_path' => 'room-images/deluxe-1_large.webp',
            'alt_text' => 'Foto Kamar Sudut 1',
            'is_cover' => true,
            'sort_order' => 1,
        ]);

        $photo2 = RoomImage::create([
            'room_type_id' => $deluxe->id,
            'path' => 'room-images/deluxe-2_large.webp',
            'thumb_path' => 'room-images/deluxe-2_large.webp',
            'medium_path' => 'room-images/deluxe-2_large.webp',
            'large_path' => 'room-images/deluxe-2_large.webp',
            'alt_text' => 'Foto Kamar Sudut 2',
            'is_cover' => false,
            'sort_order' => 2,
        ]);

        // Admin selects $photo2 with custom focal point for Rooms page (/kamar)
        $this->actingAs($this->admin, 'admin')
            ->put(route('admin.settings.update', 'general'), [
                'property_name' => 'Penginapan Kelapa Sawit',
                'hero_source' => 'room_image',
                'hero_room_image_id' => $photo2->id,
                'hero_image_focus' => 'right top',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->get(route('rooms.index'))
            ->assertOk()
            ->assertSee('room-images/deluxe-2_large.webp', false)
            ->assertSee('object-position: 80% 20%;', false);

        // Other pages use calm solid headers (no banner photo)
        $this->get(route('about'))
            ->assertOk()
            ->assertDontSee('header-depth-bg', false)
            ->assertSee('bg-sand-100', false);

        // Switching to solid ('none') never deletes RoomImage files from storage
        $this->actingAs($this->admin, 'admin')
            ->put(route('admin.settings.update', 'general'), [
                'hero_source' => 'none',
            ])
            ->assertRedirect();

        Storage::disk('public')->assertExists('room-images/deluxe-1_large.webp');
        Storage::disk('public')->assertExists('room-images/deluxe-2_large.webp');
        $this->get(route('rooms.index'))->assertOk()->assertDontSee('object-position: 80% 20%;', false);
    }

    public function test_admin_can_save_uploaded_variants_and_remove_custom_banner(): void
    {
        Storage::fake('public');

        $uploadResponse = $this->actingAs($this->admin, 'admin')
            ->postJson(route('admin.upload.image'), [
                'file' => UploadedFile::fake()->image('kamar-banner.jpg', 1400, 800),
                'directory' => 'settings',
                'variants' => true,
            ]);

        $uploadResponse->assertOk()->assertJsonPath('success', true);
        $paths = $uploadResponse->json('paths');

        $this->actingAs($this->admin, 'admin')
            ->put(route('admin.settings.update', 'general'), [
                'property_name' => 'Penginapan Kelapa Sawit',
                'hero_image' => json_encode($paths),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        Storage::disk('public')->assertExists($paths['large']);

        $this->actingAs($this->admin, 'admin')
            ->put(route('admin.settings.update', 'general'), [
                'property_name' => 'Penginapan Kelapa Sawit',
                'remove_hero_image' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        Storage::disk('public')->assertMissing($paths['large']);
        $this->assertEmpty(Setting::get('general', 'hero_image'));
        $this->assertSame('none', Setting::get('general', 'hero_source'));
    }

    public function test_settings_update_rejects_invalid_file_focus_and_unsafe_paths(): void
    {
        Storage::fake('public');

        $badFile = UploadedFile::fake()->create('dokumen.pdf', 120, 'application/pdf');

        $this->actingAs($this->admin, 'admin')
            ->from(route('admin.settings.edit', 'general'))
            ->put(route('admin.settings.update', 'general'), [
                'hero_image_file' => $badFile,
            ])
            ->assertRedirect(route('admin.settings.edit', 'general'))
            ->assertSessionHasErrors('hero_image_file');

        $this->actingAs($this->admin, 'admin')
            ->from(route('admin.settings.edit', 'general'))
            ->put(route('admin.settings.update', 'general'), [
                'hero_image' => '../outside/evil.webp',
                'hero_image_focus' => 'diagonal-unknown',
                'hero_room_image_id' => 999999,
            ])
            ->assertRedirect(route('admin.settings.edit', 'general'))
            ->assertSessionHasErrors(['hero_image', 'hero_image_focus', 'hero_room_image_id']);
    }

    public function test_guest_and_member_cannot_update_admin_settings(): void
    {
        $this->put(route('admin.settings.update', 'general'), [
            'property_name' => 'Diubah Tamu',
        ])->assertRedirect(route('admin.login'));

        $member = User::factory()->create();

        $this->actingAs($member)
            ->put(route('admin.settings.update', 'general'), [
                'property_name' => 'Diubah Member',
            ])
            ->assertRedirect(route('admin.login'));

        $this->assertNotSame('Diubah Member', Setting::get('general', 'property_name'));
    }

    public function test_all_pages_render_without_palm_fronds_or_ai_placeholder_assets(): void
    {
        $home = $this->get(route('home'));
        $home->assertOk();
        $home->assertSee('hero-rich-surface', false);
        $home->assertDontSee('-mb-16', false);

        foreach (['home', 'rooms.index', 'gallery', 'about', 'location', 'nearby-places', 'contact.create', 'faq', 'policy'] as $routeName) {
            $res = $this->get(route($routeName));
            $res->assertOk();
            $res->assertDontSee('images/hero.jpg', false);
            $res->assertDontSee('images/hero.webp', false);
            $res->assertDontSee('images.unsplash.com', false);
            $res->assertDontSee('M485 415', false);
            $res->assertDontSee('M470 500', false);
        }

        $member = User::factory()->create(['email_verified_at' => now()]);

        foreach (['member.dashboard', 'member.bookings.index', 'member.points.index', 'member.profile.edit', 'member.claim.index'] as $memberRoute) {
            $res = $this->actingAs($member)->get(route($memberRoute));
            $res->assertOk();
        }
    }
}

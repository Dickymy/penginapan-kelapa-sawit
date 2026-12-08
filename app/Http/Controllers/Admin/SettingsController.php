<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Models\RoomType;
use App\Models\Setting;
use App\Services\ImageUploadService;
use App\Support\HeroImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SettingsController extends Controller
{
    private const GROUP_LABELS = [
        'general' => 'Umum & Tampilan',
        'contact' => 'Kontak & Peta',
        'booking' => 'Waktu Menginap',
        'seo' => 'SEO',
    ];

    private const GROUPS = [
        'general' => [
            'property_name' => [
                'label' => 'Nama Penginapan',
                'type' => 'string',
                'public' => true,
            ],
            'short_description' => [
                'label' => 'Deskripsi Singkat',
                'type' => 'string',
                'input' => 'textarea',
                'rows' => 2,
                'public' => true,
            ],
            'about_content' => [
                'label' => 'Konten Tentang Kami',
                'type' => 'string',
                'input' => 'textarea',
                'rows' => 5,
                'public' => true,
            ],
            'hero_image_alt' => [
                'label' => 'Deskripsi Foto Latar Kamar (Alt Text)',
                'type' => 'string',
                'public' => true,
                'hint' => 'Opsional. Contoh: Kamar bersih dan rapi di Penginapan Kelapa Sawit.',
            ],
        ],
        'contact' => [
            'whatsapp' => ['label' => 'Nomor WhatsApp', 'type' => 'string', 'public' => true],
            'email' => ['label' => 'Email', 'type' => 'string', 'public' => true],
            'address' => ['label' => 'Alamat Lengkap', 'type' => 'string', 'input' => 'textarea', 'rows' => 2, 'public' => true],
            'map_url' => ['label' => 'URL Peta (Google Maps)', 'type' => 'url', 'public' => true],
        ],
        'booking' => [
            'check_in_time' => ['label' => 'Jam Check-in', 'type' => 'time', 'public' => true],
            'check_out_time' => ['label' => 'Jam Check-out', 'type' => 'time', 'public' => true],
        ],
        'seo' => [
            'meta_title' => ['label' => 'Meta Title', 'type' => 'string', 'public' => true],
            'meta_description' => ['label' => 'Meta Description', 'type' => 'string', 'input' => 'textarea', 'rows' => 3, 'public' => true],
        ],
    ];

    public static function hasGroup(string $group): bool
    {
        return isset(self::GROUPS[$group]);
    }

    public function edit(string $group): View
    {
        if (! self::hasGroup($group)) {
            abort(404);
        }

        $fields = self::GROUPS[$group];
        $values = [];
        foreach ($fields as $key => $config) {
            $values[$key] = Setting::get($group, $key, '');
        }

        $groupLabels = self::GROUP_LABELS;
        $currentHero = null;
        $roomTypesWithImages = collect();
        $focalPoints = HeroImage::FOCAL_POINTS;
        $heroConfig = [];

        if ($group === 'general') {
            $currentHero = HeroImage::roomsBanner();
            $roomTypesWithImages = RoomType::ordered()
                ->with('images')
                ->get()
                ->filter(fn (RoomType $rt) => $rt->images->isNotEmpty())
                ->values();

            $heroConfig = [
                'source' => (string) Setting::get('general', 'hero_source', $currentHero['source'] ?? 'auto'),
                'room_image_id' => (int) Setting::get('general', 'hero_room_image_id', $currentHero['room_image_id'] ?? 0),
                'focus' => HeroImage::normalizeFocus((string) Setting::get('general', 'hero_image_focus', 'center')),
            ];
        }

        return view('admin.settings.edit', compact(
            'group',
            'groupLabels',
            'fields',
            'values',
            'currentHero',
            'roomTypesWithImages',
            'focalPoints',
            'heroConfig'
        ));
    }

    public function update(UpdateSettingsRequest $request, string $group, ImageUploadService $imageService): RedirectResponse
    {
        $fields = self::GROUPS[$group];
        $adminId = Auth::guard('admin')->id();

        foreach ($fields as $key => $config) {
            if ($request->has($key)) {
                $value = $request->input($key) ?? '';
                Setting::set(
                    $group,
                    $key,
                    $value,
                    $adminId,
                    $config['type'],
                    $config['public'] ?? false
                );

                // Keep legacy map_link key synchronized when admin updates map_url
                if ($group === 'contact' && $key === 'map_url') {
                    Setting::set('contact', 'map_link', $value, $adminId, 'url', true);
                }
            }
        }

        if ($group === 'general') {
            try {
                $this->syncRoomsBanner($request, $imageService, $adminId);
            } catch (\InvalidArgumentException $e) {
                return back()->withInput()->with('error', $e->getMessage());
            }
        }

        return back()->with('success', 'Pengaturan berhasil disimpan.');
    }

    private function syncRoomsBanner(
        UpdateSettingsRequest $request,
        ImageUploadService $imageService,
        ?int $adminId
    ): void {
        if ($request->filled('hero_image_focus')) {
            Setting::set(
                'general',
                'hero_image_focus',
                HeroImage::normalizeFocus($request->input('hero_image_focus')),
                $adminId,
                'string',
                true
            );
        }

        $existingUploadPaths = HeroImage::parsePaths(Setting::get('general', 'hero_image'));
        $newUploadPaths = null;

        if ($request->hasFile('hero_image_file')) {
            $newUploadPaths = $imageService->uploadWithVariants($request->file('hero_image_file'), 'settings');
        } elseif ($request->filled('hero_image')) {
            $newUploadPaths = HeroImage::parsePaths($request->input('hero_image'));
        }

        if ($newUploadPaths !== null) {
            if ($existingUploadPaths && ($existingUploadPaths['original'] ?? null) !== ($newUploadPaths['original'] ?? null)) {
                $this->deleteUploadedPaths($imageService, $existingUploadPaths);
            }

            Setting::set('general', 'hero_image', $newUploadPaths, $adminId, 'json', true);
            Setting::set('general', 'hero_source', 'upload', $adminId, 'string', true);

            return;
        }

        if ($request->boolean('remove_hero_image')) {
            if ($existingUploadPaths) {
                $this->deleteUploadedPaths($imageService, $existingUploadPaths);
                Setting::set('general', 'hero_image', '', $adminId, 'string', true);
            }
            Setting::set('general', 'hero_source', 'none', $adminId, 'string', true);

            return;
        }

        if ($request->filled('hero_source')) {
            $selectedSource = (string) $request->input('hero_source');

            if ($selectedSource === 'upload' && ! $existingUploadPaths) {
                throw new \InvalidArgumentException('Silakan unggah foto terlebih dahulu sebelum memilih sumber Unggah Foto Baru.');
            }

            Setting::set('general', 'hero_source', $selectedSource, $adminId, 'string', true);

            if ($selectedSource === 'room_image' && $request->filled('hero_room_image_id')) {
                Setting::set(
                    'general',
                    'hero_room_image_id',
                    (int) $request->input('hero_room_image_id'),
                    $adminId,
                    'integer',
                    true
                );
            }
        } elseif ($request->filled('hero_room_image_id')) {
            Setting::set('general', 'hero_source', 'room_image', $adminId, 'string', true);
            Setting::set('general', 'hero_room_image_id', (int) $request->input('hero_room_image_id'), $adminId, 'integer', true);
        }
    }

    /**
     * Delete only custom files inside settings/ (never touches room-images/).
     *
     * @param  array<string, string>  $paths
     */
    private function deleteUploadedPaths(ImageUploadService $imageService, array $paths): void
    {
        foreach (array_unique(array_values($paths)) as $path) {
            if (is_string($path) && HeroImage::isSafeStoragePath($path)) {
                $imageService->delete($path);
            }
        }
    }
}

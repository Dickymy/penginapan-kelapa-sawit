<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Models\AuditLog;
use App\Models\RoomType;
use App\Models\Setting;
use App\Services\ImageUploadService;
use App\Services\LoyaltyPointService;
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
        'loyalty' => 'Poin Loyalitas',
        'email' => 'Notifikasi Email',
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
            'check_in_time' => [
                'label' => 'Jam Check-in',
                'type' => 'time',
                'public' => true,
                'hint' => 'Kosongkan jika jam check-in fleksibel.',
            ],
            'check_out_time' => [
                'label' => 'Jam Check-out Maksimal',
                'type' => 'time',
                'public' => true,
                'hint' => 'Batas maksimal tamu keluar kamar (contoh 13:00 WITA).',
            ],
        ],
        'loyalty' => [
            'enabled' => [
                'label' => 'Program Poin Aktif',
                'type' => 'boolean',
                'default' => true,
                'hint' => 'Jika nonaktif, poin baru dan penukaran berhenti sementara. Saldo member tetap tersimpan.',
            ],
            'earn_rate_percent' => [
                'label' => 'Poin per Transaksi (%)',
                'type' => 'integer',
                'default' => 5,
                'min' => 0,
                'max' => 25,
                'hint' => 'Persentase poin dari total bayar setelah menginap selesai.',
            ],
            'min_redeem' => [
                'label' => 'Minimum Penukaran (Poin)',
                'type' => 'integer',
                'default' => 5000,
                'min' => 1000,
                'max' => 1000000,
                'hint' => 'Minimal saldo agar bisa dipakai saat checkout.',
            ],
            'max_redemption_percent' => [
                'label' => 'Batas Maksimal Potongan (%)',
                'type' => 'integer',
                'default' => 20,
                'min' => 5,
                'max' => 50,
                'hint' => 'Persentase maksimal dari harga kamar per pesanan.',
            ],
            'expiry_months' => [
                'label' => 'Masa Berlaku (Bulan)',
                'type' => 'integer',
                'default' => 18,
                'min' => 1,
                'max' => 60,
                'hint' => 'Lama berlaku poin sejak diterima.',
            ],
        ],
        'email' => [
            'from_name' => [
                'label' => 'Nama Pengirim Email',
                'type' => 'string',
                'default' => 'Penginapan Kelapa Sawit',
                'hint' => 'Tampil sebagai nama pengirim di kotak masuk tamu. Alamat pengirim (From) diatur melalui file .env.',
            ],
            'reply_to_email' => [
                'label' => 'Alamat Balasan Tamu (Reply-To)',
                'type' => 'string',
                'default' => 'penginapankelapasawit@gmail.com',
                'hint' => 'Jika tamu membalas email booking, balasan masuk ke alamat ini.',
            ],
            'admin_recipients' => [
                'label' => 'Email Penerima Notifikasi Admin',
                'type' => 'string',
                'input' => 'textarea',
                'rows' => 2,
                'default' => 'penginapankelapasawit@gmail.com',
                'hint' => 'Menerima notifikasi pengajuan perubahan, pembayaran terlambat, dan ringkasan ulasan. Pisahkan dengan koma jika lebih dari satu.',
            ],
            'payment_reminder_enabled' => [
                'label' => 'Kirim Pengingat Pembayaran (1x)',
                'type' => 'boolean',
                'default' => true,
                'hint' => 'Mengirim 1 email pengingat berisi tombol bayar bila booking belum dibayar.',
            ],
            'payment_reminder_delay_minutes' => [
                'label' => 'Jeda Pengingat Bayar (Menit)',
                'type' => 'integer',
                'default' => 15,
                'min' => 5,
                'max' => 60,
                'hint' => 'Menit setelah booking dibuat sebelum pengingat dikirim (disarankan 15 menit).',
            ],
            'checkin_reminder_enabled' => [
                'label' => 'Kirim Pengingat Check-in H-1',
                'type' => 'boolean',
                'default' => true,
                'hint' => 'Hanya dikirim bila tamu memesan minimal 2 hari sebelum check-in.',
            ],
            'checkin_reminder_time' => [
                'label' => 'Jam Kirim Pengingat Check-in (WITA)',
                'type' => 'time',
                'default' => '09:00',
            ],
            'post_checkout_enabled' => [
                'label' => 'Kirim Ucapan & Ajakan Ulasan',
                'type' => 'boolean',
                'default' => true,
                'hint' => 'Dikirim H+1 setelah check-out hanya kepada tamu yang belum menulis ulasan.',
            ],
            'post_checkout_time' => [
                'label' => 'Jam Kirim Email Pasca-Checkout (WITA)',
                'type' => 'time',
                'default' => '10:00',
            ],
            'admin_review_digest_enabled' => [
                'label' => 'Ringkasan Ulasan Harian ke Admin',
                'type' => 'boolean',
                'default' => true,
                'hint' => 'Menggabungkan ulasan baru dalam 1 email ringkasan harian, bukan per ulasan.',
            ],
            'admin_review_digest_time' => [
                'label' => 'Jam Kirim Ringkasan Ulasan (WITA)',
                'type' => 'time',
                'default' => '18:00',
            ],
            'admin_late_payment_alert_enabled' => [
                'label' => 'Peringatan Pembayaran Terlambat ke Admin',
                'type' => 'boolean',
                'default' => true,
                'hint' => 'Kirim email ke admin jika pembayaran masuk setelah booking kedaluwarsa/dibatalkan.',
            ],
            'contact_auto_reply_enabled' => [
                'label' => 'Balasan Otomatis Form Kontak',
                'type' => 'boolean',
                'default' => false,
                'hint' => 'Disarankan nonaktif agar form kontak tidak disalahgunakan. Konfirmasi sudah tampil di layar.',
            ],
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
        $loyaltyDefaults = $group === 'loyalty' ? app(LoyaltyPointService::class)->getRules() : [];
        foreach ($fields as $key => $config) {
            $default = $group === 'loyalty' && array_key_exists($key, $loyaltyDefaults)
                ? $loyaltyDefaults[$key]
                : ($config['default'] ?? '');
            $values[$key] = Setting::get($group, $key, $default);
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

        $updatedKeys = [];
        foreach ($fields as $key => $config) {
            if (($config['type'] ?? 'string') === 'boolean') {
                Setting::set(
                    $group,
                    $key,
                    $request->boolean($key),
                    $adminId,
                    'boolean',
                    $config['public'] ?? false
                );
                $updatedKeys[] = $key;
                continue;
            }

            if ($request->has($key)) {
                $raw = $request->input($key);
                $value = ($config['type'] ?? 'string') === 'integer'
                    ? (int) ($raw ?? ($config['default'] ?? 0))
                    : ($raw ?? '');

                Setting::set(
                    $group,
                    $key,
                    $value,
                    $adminId,
                    $config['type'],
                    $config['public'] ?? false
                );
                $updatedKeys[] = $key;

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

        AuditLog::record(
            action: 'settings_updated',
            actorType: 'admin',
            actorId: $adminId,
            subjectType: 'setting_group',
            metadata: [
                'group' => $group,
                'updated_keys' => $updatedKeys,
            ],
        );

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

        if ($request->boolean('remove_hero_image')) {
            if ($existingUploadPaths) {
                $this->deleteUploadedPaths($imageService, $existingUploadPaths);
                Setting::set('general', 'hero_image', '', $adminId, 'string', true);
            }
            Setting::set('general', 'hero_source', 'none', $adminId, 'string', true);

            return;
        }

        $requestedSource = $request->filled('hero_source') ? (string) $request->input('hero_source') : null;
        $newUploadPaths = null;

        // Only process uploaded hero_image when the admin explicitly chose 'upload' (or did not specify hero_source)
        if ($requestedSource === null || $requestedSource === 'upload') {
            if ($request->hasFile('hero_image_file')) {
                $newUploadPaths = $imageService->uploadWithVariants($request->file('hero_image_file'), 'settings');
            } elseif ($request->filled('hero_image')) {
                $newUploadPaths = HeroImage::parsePaths($request->input('hero_image'));
            }
        }

        if ($newUploadPaths !== null) {
            if ($existingUploadPaths && ($existingUploadPaths['original'] ?? null) !== ($newUploadPaths['original'] ?? null)) {
                $this->deleteUploadedPaths($imageService, $existingUploadPaths);
            }

            Setting::set('general', 'hero_image', $newUploadPaths, $adminId, 'json', true);
            Setting::set('general', 'hero_source', 'upload', $adminId, 'string', true);

            return;
        }

        if ($requestedSource !== null) {
            $selectedSource = $requestedSource;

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

<?php

namespace App\Http\Requests\Admin;

use App\Http\Controllers\Admin\SettingsController;
use App\Support\HeroImage;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Auth::guard('admin')->check();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $group = (string) $this->route('group');
        $maxKb = (int) config('image.upload_max_mb', 15) * 1024;
        $focusKeys = array_keys(HeroImage::FOCAL_POINTS);

        return match ($group) {
            'general' => [
                'property_name' => ['nullable', 'string', 'max:191'],
                'short_description' => ['nullable', 'string', 'max:500'],
                'about_content' => ['nullable', 'string', 'max:10000'],

                // Foto Latar Halaman Kamar (/kamar)
                'hero_source' => ['nullable', Rule::in(HeroImage::SOURCES)],
                'hero_room_image_id' => ['nullable', 'integer', 'exists:room_images,id'],
                'hero_image_focus' => ['nullable', Rule::in($focusKeys)],
                'hero_image_alt' => ['nullable', 'string', 'max:255'],
                'hero_image_file' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', "max:{$maxKb}"],
                'hero_image' => [
                    'nullable',
                    'string',
                    'max:2000',
                    function (string $attribute, mixed $value, Closure $fail): void {
                        if ($value !== null && trim((string) $value) !== '' && HeroImage::parsePaths($value) === null) {
                            $fail('Path foto latar kamar tidak valid.');
                        }
                    },
                ],
                'remove_hero_image' => ['nullable', 'boolean'],
            ],
            'contact' => [
                'whatsapp' => ['nullable', 'string', 'max:50'],
                'email' => ['nullable', 'email', 'max:191'],
                'address' => ['nullable', 'string', 'max:500'],
                'map_url' => ['nullable', 'url', 'max:1000'],
            ],
            'booking' => [
                'check_in_time' => ['nullable', 'date_format:H:i'],
                'check_out_time' => ['nullable', 'date_format:H:i'],
            ],
            'loyalty' => [
                'enabled' => ['nullable', 'boolean'],
                'earn_rate_percent' => ['required', 'integer', 'min:0', 'max:25'],
                'min_redeem' => ['required', 'integer', 'min:1000', 'max:1000000'],
                'max_redemption_percent' => ['required', 'integer', 'min:5', 'max:50'],
                'expiry_months' => ['required', 'integer', 'min:1', 'max:60'],
            ],
            'email' => [
                'from_name' => ['nullable', 'string', 'max:120'],
                'reply_to_email' => ['nullable', 'email', 'max:191'],
                'admin_recipients' => [
                    'nullable',
                    'string',
                    'max:1000',
                    function (string $attribute, mixed $value, Closure $fail): void {
                        $raw = trim((string) $value);
                        if ($raw === '') {
                            return;
                        }
                        $parts = preg_split('/[\s,;]+/', $raw) ?: [];
                        foreach ($parts as $part) {
                            $part = trim($part);
                            if ($part !== '' && ! filter_var($part, FILTER_VALIDATE_EMAIL)) {
                                $fail("Alamat email penerima admin tidak valid: {$part}");
                                return;
                            }
                        }
                    },
                ],
                'payment_reminder_enabled' => ['nullable', 'boolean'],
                'payment_reminder_delay_minutes' => ['nullable', 'integer', 'min:5', 'max:60'],
                'checkin_reminder_enabled' => ['nullable', 'boolean'],
                'checkin_reminder_time' => ['nullable', 'date_format:H:i'],
                'post_checkout_enabled' => ['nullable', 'boolean'],
                'post_checkout_time' => ['nullable', 'date_format:H:i'],
                'admin_review_digest_enabled' => ['nullable', 'boolean'],
                'admin_review_digest_time' => ['nullable', 'date_format:H:i'],
                'admin_late_payment_alert_enabled' => ['nullable', 'boolean'],
                'contact_auto_reply_enabled' => ['nullable', 'boolean'],
            ],
            'seo' => [
                'meta_title' => ['nullable', 'string', 'max:191'],
                'meta_description' => ['nullable', 'string', 'max:500'],
            ],
            default => [],
        };
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $maxMb = (int) config('image.upload_max_mb', 15);

        return [
            'hero_room_image_id.exists' => 'Foto tipe kamar yang dipilih tidak ditemukan.',
            'hero_image_focus.in' => 'Titik fokus foto tidak valid.',
            'hero_image_file.image' => 'File foto harus berupa gambar yang valid.',
            'hero_image_file.mimes' => 'Format foto yang didukung: JPG, PNG, atau WEBP.',
            'hero_image_file.max' => "Ukuran foto maksimal {$maxMb} MB.",
            'email.email' => 'Format alamat email tidak valid.',
            'map_url.url' => 'URL peta harus diawali http:// atau https://.',
            'check_in_time.date_format' => 'Format jam check-in harus HH:MM (contoh 12:00), atau kosongkan jika fleksibel.',
            'check_out_time.date_format' => 'Format jam check-out harus HH:MM (contoh 13:00).',
            'reply_to_email.email' => 'Format alamat Reply-To tidak valid.',
            'payment_reminder_delay_minutes.min' => 'Jeda pengingat bayar minimal 5 menit.',
            'payment_reminder_delay_minutes.max' => 'Jeda pengingat bayar maksimal 60 menit.',
            'checkin_reminder_time.date_format' => 'Format jam pengingat check-in harus HH:MM.',
            'post_checkout_time.date_format' => 'Format jam email pasca-checkout harus HH:MM.',
            'admin_review_digest_time.date_format' => 'Format jam ringkasan ulasan harus HH:MM.',
            'earn_rate_percent.required' => 'Persentase cashback poin wajib diisi.',
            'earn_rate_percent.min' => 'Persentase cashback poin minimal 0%.',
            'earn_rate_percent.max' => 'Persentase cashback poin maksimal 25%.',
            'min_redeem.required' => 'Minimum poin untuk ditukar wajib diisi.',
            'min_redeem.min' => 'Minimum penukaran poin paling sedikit 1.000 poin.',
            'max_redemption_percent.required' => 'Maksimal potongan kamar wajib diisi.',
            'max_redemption_percent.min' => 'Maksimal potongan kamar minimal 5%.',
            'max_redemption_percent.max' => 'Maksimal potongan kamar maksimal 50%.',
            'expiry_months.required' => 'Masa berlaku poin wajib diisi.',
            'expiry_months.min' => 'Masa berlaku poin minimal 1 bulan.',
            'expiry_months.max' => 'Masa berlaku poin maksimal 60 bulan.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if (! SettingsController::hasGroup((string) $this->route('group'))) {
            abort(404);
        }

        if ($this->has('hero_room_image_id') && trim((string) $this->input('hero_room_image_id')) === '') {
            $this->merge(['hero_room_image_id' => null]);
        }
    }
}

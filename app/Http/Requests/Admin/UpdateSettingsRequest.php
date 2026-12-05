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
            'check_in_time.date_format' => 'Format jam check-in harus HH:MM (contoh 14:00).',
            'check_out_time.date_format' => 'Format jam check-out harus HH:MM (contoh 12:00).',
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

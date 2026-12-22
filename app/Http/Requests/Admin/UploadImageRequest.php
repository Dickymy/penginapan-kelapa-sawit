<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UploadImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $maxMb = (int) config('image.upload_max_mb', 15);

        return [
            'file' => ['required', 'file', 'image', 'mimes:jpeg,jpg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:' . ($maxMb * 1024)],
            'directory' => ['required', 'string', 'in:galleries,room-images,nearby-places,settings'],
            'variants' => ['nullable', 'boolean'],
            'client_original_size' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        $maxMb = (int) config('image.upload_max_mb', 15);

        return [
            'file.required' => 'Pilih gambar untuk diunggah.',
            'file.file' => 'File gagal diterima server. Coba pilih ulang gambar.',
            'file.image' => 'File yang diunggah harus berupa gambar asli.',
            'file.mimes' => 'Format gambar yang didukung hanya JPG, PNG, atau WEBP.',
            'file.mimetypes' => 'Tipe file tidak valid. Gunakan gambar JPG, PNG, atau WEBP.',
            'file.max' => "Ukuran gambar maksimal {$maxMb} MB.",
        ];
    }
}

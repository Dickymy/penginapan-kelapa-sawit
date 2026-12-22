<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmTwoFactorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'regex:/^[0-9\s-]{6,10}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Masukkan kode 6 digit dari aplikasi authenticator Anda.',
            'code.regex' => 'Kode verifikasi harus berupa 6 angka.',
        ];
    }
}

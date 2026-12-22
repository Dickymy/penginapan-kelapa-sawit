<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class RegenerateRecoveryCodesRequest extends FormRequest
{
    protected $errorBag = 'regenerateRecoveryCodes';

    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'current_password:admin'],
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.required' => 'Masukkan kata sandi admin untuk konfirmasi.',
            'current_password.current_password' => 'Kata sandi yang dimasukkan tidak sesuai.',
        ];
    }
}

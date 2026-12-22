<?php

namespace App\Http\Requests\Member;

use Illuminate\Foundation\Http\FormRequest;

class UpdateEmailPreferencesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email_reminders_enabled' => ['nullable', 'boolean'],
            'email_review_requests_enabled' => ['nullable', 'boolean'],
        ];
    }
}

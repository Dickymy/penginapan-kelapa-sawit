<?php

namespace App\Http\Requests\Member;

use App\Enums\BookingStatus;
use Illuminate\Foundation\Http\FormRequest;

class StoreBookingCancellationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $booking = $this->route('booking');
        $user = $this->user('web');

        return $booking
            && $user
            && (int) $booking->user_id === (int) $user->id
            && $booking->status === BookingStatus::Confirmed;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'bank_name' => trim((string) $this->input('bank_name', '')),
            'account_number' => trim((string) $this->input('account_number', '')),
            'account_name' => trim((string) $this->input('account_name', '')),
            'reason' => trim((string) $this->input('reason', '')),
        ]);
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:500'],
            'bank_name' => ['required', 'string', 'max:100'],
            'account_number' => ['required', 'string', 'max:50'],
            'account_name' => ['required', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'bank_name.required' => 'Nama bank wajib diisi.',
            'account_number.required' => 'Nomor rekening wajib diisi.',
            'account_name.required' => 'Nama pemilik rekening wajib diisi.',
            'reason.required' => 'Alasan pembatalan wajib diisi.',
        ];
    }
}

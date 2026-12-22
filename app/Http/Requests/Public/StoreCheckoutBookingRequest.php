<?php

namespace App\Http\Requests\Public;

use App\Support\ArrivalTimeSlots;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCheckoutBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'room_type_id' => ['required', 'exists:room_types,id'],
            'check_in' => ['required', 'date', 'after_or_equal:today'],
            'check_out' => ['required', 'date', 'after:check_in'],
            'guest_count' => ['required', 'integer', 'min:1', 'max:10'],
            'guest_name' => ['required', 'string', 'max:150'],
            'guest_email' => ['required', 'email', 'max:191'],
            'guest_whatsapp' => ['required', 'string', 'max:32', 'regex:/\d{8,}/'],
            'arrival_estimate' => ['nullable', 'string', Rule::in(ArrivalTimeSlots::validValues())],
            'special_request' => ['nullable', 'string', 'max:1000'],
            'policy_accepted' => ['accepted'],
            'idempotency_key' => ['required', 'string'],
            'addons' => ['nullable', 'array'],
            'addons.*.addon_id' => ['required_with:addons', Rule::exists('addons', 'id')->where('is_active', true)],
            'addons.*.quantity' => ['required_with:addons', 'integer', 'min:1', 'max:20'],
            'use_points' => ['nullable', 'boolean'],
            'promo_code' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'guest_whatsapp.regex' => 'Nomor WhatsApp tidak valid. Masukkan minimal 8 digit angka.',
        ];
    }

    public function stayDurationNights(): int
    {
        return (int) Carbon::parse($this->validated('check_in'))
            ->diffInDays(Carbon::parse($this->validated('check_out')));
    }
}

<?php

namespace App\Http\Requests\Member;

use App\Enums\BookingStatus;
use App\Models\RoomType;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;

class StoreBookingChangeRequest extends FormRequest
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

    public function rules(): array
    {
        $maxGuests = $this->resolveMaxGuests();
        $minDays = max(0, (int) config('booking.change_min_days_before_checkin', 2));
        $earliestCheckIn = today()->addDays($minDays)->format('Y-m-d');

        return [
            'type' => ['nullable', 'string', 'in:reschedule,room_change,guest_update'],
            'check_in' => ['required', 'date', 'after_or_equal:' . $earliestCheckIn],
            'check_out' => [
                'required',
                'date',
                'after:check_in',
                function ($attribute, $value, $fail) {
                    $checkIn = $this->input('check_in');
                    if ($checkIn && strtotime((string) $checkIn) && strtotime((string) $value)) {
                        if ((int) Carbon::parse($checkIn)->diffInDays(Carbon::parse($value)) > 90) {
                            $fail('Durasi menginap maksimal 90 malam.');
                        }
                    }
                },
            ],
            'room_type_id' => ['required', 'integer', 'exists:room_types,id'],
            'guest_count' => ['required', 'integer', 'min:1', 'max:' . $maxGuests],
            'notes' => ['nullable', 'string', 'max:300'],
        ];
    }

    public function messages(): array
    {
        $maxGuests = $this->resolveMaxGuests();
        $minDays = max(0, (int) config('booking.change_min_days_before_checkin', 2));
        $earliestCheckIn = today()->addDays($minDays);

        $checkInMinMessage = $minDays > 0
            ? "Tanggal check-in baru minimal H+{$minDays} dari hari ini ({$earliestCheckIn->translatedFormat('d M Y')})."
            : 'Tanggal check-in tidak boleh sebelum hari ini.';

        return [
            'check_in.required' => 'Tanggal check-in baru wajib dipilih.',
            'check_in.after_or_equal' => $checkInMinMessage,
            'check_out.required' => 'Tanggal check-out baru wajib dipilih.',
            'check_out.after' => 'Tanggal check-out harus setelah tanggal check-in.',
            'room_type_id.required' => 'Tipe kamar wajib dipilih.',
            'room_type_id.exists' => 'Tipe kamar tidak ditemukan.',
            'guest_count.required' => 'Jumlah tamu wajib diisi.',
            'guest_count.min' => 'Jumlah tamu minimal 1 orang.',
            'guest_count.max' => "Jumlah tamu maksimal {$maxGuests} orang untuk tipe kamar ini.",
            'notes.max' => 'Catatan maksimal 300 karakter.',
        ];
    }

    private function resolveMaxGuests(): int
    {
        $defaultMax = (int) config('booking.max_guests_per_room', 4);
        $roomTypeId = (int) $this->input('room_type_id');

        if ($roomTypeId > 0) {
            $roomType = RoomType::find($roomTypeId);
            if ($roomType) {
                return max($defaultMax, (int) $roomType->capacity);
            }
        }

        return $defaultMax;
    }
}

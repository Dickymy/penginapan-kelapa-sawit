<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Exceptions\RoomNotAvailableException;
use App\Models\Booking;
use App\Models\Room;
use App\Models\RoomType;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class AvailabilityService
{
    /**
     * Search available room types for given dates and guest count.
     * Informational — not authoritative for booking.
     */
    public function searchAvailableRoomTypes(Carbon $checkIn, Carbon $checkOut, int $guestCount, ?string $preferredSlug = null): Collection
    {
        // Tampilkan seluruh tipe kamar aktif tanpa menyembunyikan kamar karena jumlah tamu melebihi kapasitas;
        // ketidaktersediaan hanya disebabkan oleh booking aktif / blokir kamar pada tanggal tersebut,
        // sedangkan kelebihan tamu direkomendasikan menambah layanan Extra Bed.
        $roomTypes = RoomType::active()
            ->ordered()
            ->with(['images', 'facilities' => fn ($q) => $q->active()->ordered()])
            ->get();

        $results = $roomTypes->map(function (RoomType $roomType) use ($checkIn, $checkOut, $guestCount) {
            $rooms = Room::where('room_type_id', $roomType->id)
                ->sellable()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            $availableRooms = collect();
            $blockedRooms = collect();
            $bookedRooms = collect();

            foreach ($rooms as $room) {
                // Check if blocked
                $block = \DB::table('room_blocks')
                    ->where('room_id', $room->id)
                    ->where('start_date', '<', $checkOut->toDateString())
                    ->where(function ($q) use ($checkIn) {
                        $q->where('end_date', '>', $checkIn->toDateString())
                          ->orWhereNull('end_date');
                    })
                    ->first();

                if ($block) {
                    $blockedRooms->push([
                        'room' => $room,
                        'reason' => $block->reason
                    ]);
                    continue;
                }

                // Check if booked
                $hasBooking = Booking::where('room_id', $room->id)
                    ->where('check_in', '<', $checkOut->toDateString())
                    ->where('check_out', '>', $checkIn->toDateString())
                    ->where(function (Builder $query) {
                        $query->whereIn('status', [
                            BookingStatus::Confirmed->value,
                            BookingStatus::CheckedIn->value,
                        ])
                        ->orWhere(function (Builder $q) {
                            $q->where('status', BookingStatus::PendingPayment->value)
                              ->where('payment_expires_at', '>', now());
                        });
                    })
                    ->exists();

                if ($hasBooking) {
                    $bookedRooms->push($room);
                    continue;
                }

                $availableRooms->push($room);
            }

            return [
                'room_type' => $roomType,
                'total_rooms' => $rooms->count(),
                'available_count' => $availableRooms->count(),
                'available_rooms' => $availableRooms,
                'blocked_rooms' => $blockedRooms,
                'booked_rooms' => $bookedRooms,
                'exceeds_capacity' => $guestCount > $roomType->capacity,
                'extra_guests' => max(0, $guestCount - $roomType->capacity),
            ];
        });

        // Sort:
        // 1. Kamar pilihan tamu (dari halaman detail) selalu paling atas
        // 2. Kamar tersedia sebelum kamar penuh/diblokir
        // 3. Kamar yang sesuai kapasitas sebelum yang perlu Extra Bed (dan selisih ekstra terkecil lebih dulu)
        // 4. Urutan default tipe kamar (sort_order, id)
        return $results
            ->sortBy(fn ($item) => [
                ($preferredSlug && $item['room_type']->slug === $preferredSlug) ? 0 : 1,
                $item['available_count'] > 0 ? 0 : 1,
                $item['exceeds_capacity'] ? 1 : 0,
                $item['extra_guests'],
                $item['room_type']->sort_order ?? 0,
                $item['room_type']->id,
            ])
            ->values();
    }

    /**
     * Find available physical rooms for a specific room type.
     */
    public function findAvailableRooms(int $roomTypeId, Carbon $checkIn, Carbon $checkOut, ?int $excludeBookingId = null): Collection
    {
        $rooms = Room::where('room_type_id', $roomTypeId)
            ->sellable()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return $rooms->filter(fn (Room $room) => $this->isRoomAvailable($room->id, $checkIn, $checkOut, $excludeBookingId));
    }

    /**
     * Check if a specific room is available for given dates.
     */
    public function isRoomAvailable(int $roomId, Carbon $checkIn, Carbon $checkOut, ?int $excludeBookingId = null): bool
    {
        // Check booking conflicts
        $hasBookingConflict = Booking::where('room_id', $roomId)
            ->where('check_in', '<', $checkOut->toDateString())
            ->where('check_out', '>', $checkIn->toDateString())
            ->where(function (Builder $query) {
                $query->whereIn('status', [
                    BookingStatus::Confirmed->value,
                    BookingStatus::CheckedIn->value,
                ])
                ->orWhere(function (Builder $q) {
                    $q->where('status', BookingStatus::PendingPayment->value)
                      ->where('payment_expires_at', '>', now());
                });
            })
            ->when($excludeBookingId, fn (Builder $q) => $q->where('id', '!=', $excludeBookingId))
            ->exists();

        if ($hasBookingConflict) {
            return false;
        }

        // Check room block conflicts
        $hasBlockConflict = \DB::table('room_blocks')
            ->where('room_id', $roomId)
            ->where('start_date', '<', $checkOut->toDateString())
            ->where(function ($q) use ($checkIn) {
                $q->where('end_date', '>', $checkIn->toDateString())
                  ->orWhereNull('end_date');
            })
            ->exists();

        return ! $hasBlockConflict;
    }

    /**
     * Authoritative check — throws if room not available.
     * Used inside transaction after locking.
     */
    public function assertRoomAvailableForBooking(int $roomId, Carbon $checkIn, Carbon $checkOut, ?int $excludeBookingId = null): void
    {
        if (! $this->isRoomAvailable($roomId, $checkIn, $checkOut, $excludeBookingId)) {
            throw new RoomNotAvailableException(
                'Kamar tidak tersedia untuk tanggal yang dipilih.'
            );
        }
    }
}

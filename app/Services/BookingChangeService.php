<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\RoomNotAvailableException;
use App\Models\Booking;
use App\Models\BookingChangeRequest;
use App\Models\BookingNightPrice;
use App\Models\BookingStatusHistory;
use App\Models\Payment;
use App\Models\Room;
use App\Models\RoomType;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BookingChangeService
{
    public function __construct(
        private AvailabilityService $availabilityService,
        private PricingService $pricingService,
        private MidtransPaymentService $paymentService,
        private LoyaltyPointService $loyaltyPointService,
    ) {}

    /**
     * Maximum allowed guests for a room type (at least config max_guests_per_room, or room capacity if larger).
     */
    public function maxGuestsForRoomType(RoomType $roomType): int
    {
        return max((int) config('booking.max_guests_per_room', 4), (int) $roomType->capacity);
    }

    /**
     * Minimum calendar days before check-in required to submit a booking change request.
     */
    public function changeMinDaysBeforeCheckIn(): int
    {
        return max(0, (int) config('booking.change_min_days_before_checkin', 2));
    }

    /**
     * Minimum calendar days before check-in required to submit a cancellation request.
     */
    public function cancelMinDaysBeforeCheckIn(): int
    {
        return max(0, (int) config('booking.cancel_min_days_before_checkin', 1));
    }

    /**
     * Earliest allowed new check-in date for a change request (in business timezone).
     */
    public function earliestAllowedChangeCheckIn(): Carbon
    {
        return today()->addDays($this->changeMinDaysBeforeCheckIn())->startOfDay();
    }

    /**
     * Single source of truth for whether a booking can be changed or cancelled by the member.
     *
     * @return array{
     *   can_change: bool,
     *   can_cancel: bool,
     *   has_pending_request: bool,
     *   change_block_reason: ?string,
     *   change_block_message: ?string,
     *   cancel_block_reason: ?string,
     *   cancel_block_message: ?string,
     *   days_until_checkin: int,
     *   days_until_change_deadline: int,
     *   change_min_days: int,
     *   cancel_min_days: int,
     *   change_deadline: Carbon,
     *   earliest_new_check_in: Carbon,
     * }
     */
    public function eligibility(Booking $booking): array
    {
        $changeMinDays = $this->changeMinDaysBeforeCheckIn();
        $cancelMinDays = $this->cancelMinDaysBeforeCheckIn();

        $today = today()->startOfDay();
        $checkIn = $booking->check_in->copy()->startOfDay();
        $daysUntilCheckIn = (int) $today->diffInDays($checkIn, false);
        $changeDeadline = $checkIn->copy()->subDays($changeMinDays);
        $daysUntilChangeDeadline = (int) $today->diffInDays($changeDeadline, false);
        $earliestNewCheckIn = $this->earliestAllowedChangeCheckIn();

        $hasPendingRequest = $booking->relationLoaded('changeRequests')
            ? $booking->changeRequests->contains(fn ($r) => $r->status === 'pending')
            : $booking->changeRequests()->where('status', 'pending')->exists();

        $canChange = false;
        $changeBlockReason = null;
        $changeBlockMessage = null;

        if ($booking->status !== BookingStatus::Confirmed) {
            $changeBlockReason = 'not_confirmed';
            $changeBlockMessage = 'Hanya booking yang sudah dikonfirmasi yang dapat diajukan perubahan.';
        } elseif ($hasPendingRequest) {
            $changeBlockReason = 'pending_request';
            $changeBlockMessage = 'Anda sudah memiliki pengajuan perubahan yang sedang diproses. Harap tunggu konfirmasi admin atau batalkan pengajuan sebelumnya.';
        } elseif ($daysUntilCheckIn < 0) {
            $changeBlockReason = 'past';
            $changeBlockMessage = 'Tanggal check-in pesanan ini sudah lewat sehingga tidak dapat diajukan perubahan.';
        } elseif ($daysUntilCheckIn < $changeMinDays) {
            $changeBlockReason = 'within_cutoff';
            $changeBlockMessage = $daysUntilCheckIn === 0
                ? "Pengajuan perubahan jadwal tidak dapat dilakukan pada hari H check-in (batas maksimal H-{$changeMinDays} sebelum check-in). Hubungi resepsionis jika Anda memerlukan bantuan."
                : "Pengajuan perubahan jadwal hanya dapat dilakukan maksimal H-{$changeMinDays} sebelum tanggal check-in (paling lambat {$changeDeadline->translatedFormat('d M Y')}). Hubungi resepsionis jika Anda memerlukan bantuan.";
        } else {
            $canChange = true;
        }

        $canCancel = false;
        $cancelBlockReason = null;
        $cancelBlockMessage = null;

        if ($booking->status !== BookingStatus::Confirmed) {
            $cancelBlockReason = 'not_confirmed';
            $cancelBlockMessage = 'Hanya booking yang sudah dikonfirmasi yang dapat dibatalkan.';
        } elseif ($hasPendingRequest) {
            $cancelBlockReason = 'pending_request';
            $cancelBlockMessage = 'Anda sudah memiliki pengajuan yang sedang diproses. Harap tunggu konfirmasi admin terlebih dahulu.';
        } elseif ($daysUntilCheckIn < $cancelMinDays) {
            $cancelBlockReason = $daysUntilCheckIn < 0 ? 'past' : 'within_cutoff';
            $cancelBlockMessage = "Pembatalan hanya dapat dilakukan maksimal H-{$cancelMinDays} sebelum tanggal check-in.";
        } else {
            $canCancel = true;
        }

        return [
            'can_change' => $canChange,
            'can_cancel' => $canCancel,
            'has_pending_request' => $hasPendingRequest,
            'change_block_reason' => $changeBlockReason,
            'change_block_message' => $changeBlockMessage,
            'cancel_block_reason' => $cancelBlockReason,
            'cancel_block_message' => $cancelBlockMessage,
            'days_until_checkin' => $daysUntilCheckIn,
            'days_until_change_deadline' => $daysUntilChangeDeadline,
            'change_min_days' => $changeMinDays,
            'cancel_min_days' => $cancelMinDays,
            'change_deadline' => $changeDeadline,
            'earliest_new_check_in' => $earliestNewCheckIn,
        ];
    }

    /**
     * Detect actual change type by comparing requested values against the current booking.
     * Returns null if nothing actually changed.
     */
    public function detectChangeType(
        Booking $booking,
        Carbon $checkIn,
        Carbon $checkOut,
        int $roomTypeId,
        int $guestCount,
    ): ?string {
        $currentRoomTypeId = (int) ($booking->room?->room_type_id ?? 0);
        $roomChanged = $currentRoomTypeId > 0 && $roomTypeId !== $currentRoomTypeId;
        $datesChanged = $checkIn->format('Y-m-d') !== $booking->check_in->format('Y-m-d')
            || $checkOut->format('Y-m-d') !== $booking->check_out->format('Y-m-d');
        $guestChanged = $guestCount !== (int) $booking->guest_count;

        if (! $roomChanged && ! $datesChanged && ! $guestChanged) {
            return null;
        }

        if ($roomChanged) {
            return 'room_change';
        }

        if ($datesChanged) {
            return 'reschedule';
        }

        return 'guest_update';
    }

    /**
     * Preview the change request.
     */
    public function previewChange(Booking $booking, array $requestedData): array
    {
        $booking->loadMissing(['room.roomType', 'addons']);

        $eligibility = $this->eligibility($booking);
        if (! $eligibility['can_change']) {
            throw new \RuntimeException($eligibility['change_block_message']);
        }

        $checkIn = Carbon::parse($requestedData['check_in'])->startOfDay();
        $checkOut = Carbon::parse($requestedData['check_out'])->startOfDay();

        $earliestCheckIn = $eligibility['earliest_new_check_in'];
        if ($checkIn->lt($earliestCheckIn)) {
            $minDays = $eligibility['change_min_days'];
            $message = $minDays > 0
                ? "Tanggal check-in baru minimal H+{$minDays} dari hari ini ({$earliestCheckIn->translatedFormat('d M Y')})."
                : 'Tanggal check-in tidak boleh sebelum hari ini.';

            throw new \InvalidArgumentException($message);
        }

        if (! $checkOut->isAfter($checkIn)) {
            throw new \InvalidArgumentException('Tanggal check-out harus setelah tanggal check-in.');
        }

        if ((int) $checkIn->diffInDays($checkOut) > 90) {
            throw new \InvalidArgumentException('Durasi menginap maksimal 90 malam.');
        }

        $currentRoomTypeId = (int) ($booking->room?->room_type_id ?? 0);
        $roomTypeId = (int) ($requestedData['room_type_id'] ?? $currentRoomTypeId);
        $guestCount = (int) ($requestedData['guest_count'] ?? $booking->guest_count);

        $roomType = RoomType::findOrFail($roomTypeId);

        if (! $roomType->is_active && $roomTypeId !== $currentRoomTypeId) {
            throw new \InvalidArgumentException('Tipe kamar yang dipilih sedang tidak tersedia.');
        }

        $maxGuests = $this->maxGuestsForRoomType($roomType);
        if ($guestCount < 1 || $guestCount > $maxGuests) {
            throw new \InvalidArgumentException("Jumlah tamu harus antara 1 sampai {$maxGuests} orang untuk {$roomType->name}.");
        }

        $detectedType = $this->detectChangeType($booking, $checkIn, $checkOut, $roomTypeId, $guestCount);
        $hasChanges = $detectedType !== null;

        // Validasi ketersediaan (exclude booking ini sendiri jika tipe kamar tetap sama)
        $excludeBookingId = ($roomTypeId === $currentRoomTypeId) ? $booking->id : null;
        $availableRooms = $this->availabilityService->findAvailableRooms($roomTypeId, $checkIn, $checkOut, $excludeBookingId);

        $isAvailable = $availableRooms->isNotEmpty();

        // Hitung harga baru kamar (subtotal)
        $quote = $this->pricingService->calculateQuote($roomType, $checkIn, $checkOut);

        // Bawa (carry over) layanan tambahan yang lama ke perhitungan baru
        $existingAddons = $booking->addons->map(function ($addon) {
            return [
                'addon_id' => $addon->addon_id,
                'quantity' => $addon->quantity,
            ];
        })->toArray();

        if (! empty($existingAddons)) {
            $quote = $this->pricingService->calculateQuoteWithAddons($quote, $existingAddons);
        } else {
            $quote['addon_total'] = 0;
            $quote['addon_details'] = [];
        }

        $newTotal = $quote['total_amount'];

        // Jika booking pakai poin/promo, pertahankan diskon tersebut
        $newTotalWithOldDiscounts = max(0, $newTotal - $booking->promotion_discount - $booking->points_discount);

        $priceDifference = $newTotalWithOldDiscounts - $booking->total_amount;

        $detectedTypeLabel = match ($detectedType) {
            'room_change' => 'Perubahan Tipe Kamar',
            'reschedule' => 'Perubahan Jadwal',
            'guest_update' => 'Perubahan Jumlah Tamu',
            default => null,
        };

        $message = ! $isAvailable
            ? 'Kamar tidak tersedia untuk tipe dan tanggal tersebut. Silakan pilih tanggal atau tipe kamar lain.'
            : ($hasChanges ? 'Kamar tersedia.' : 'Belum ada perubahan dari booking saat ini.');

        return [
            'is_available' => $isAvailable,
            'has_changes' => $hasChanges,
            'detected_type' => $detectedType,
            'detected_type_label' => $detectedTypeLabel,
            'available_room_id' => $isAvailable ? $availableRooms->first()->id : null,
            'room_type_name' => $roomType->name,
            'room_capacity' => (int) $roomType->capacity,
            'max_guests' => $maxGuests,
            'exceeds_capacity' => $guestCount > (int) $roomType->capacity,
            'room_subtotal' => $quote['subtotal'],
            'addon_total' => $quote['addon_total'],
            'addon_details' => $quote['addon_details'],
            'promotion_discount' => $booking->promotion_discount,
            'points_discount' => $booking->points_discount,
            'new_total' => $newTotalWithOldDiscounts,
            'old_total' => $booking->total_amount,
            'price_difference' => $priceDifference,
            'nights' => $quote['nights'],
            'message' => $message,
        ];
    }

    /**
     * Submit a new change request.
     */
    public function submitRequest(Booking $booking, array $requestedData, ?string $type, int $userId): BookingChangeRequest
    {
        if ((int) $booking->user_id !== $userId) {
            throw new \RuntimeException('Anda tidak memiliki izin untuk mengubah booking ini.');
        }

        $eligibility = $this->eligibility($booking);
        if (! $eligibility['can_change']) {
            throw new \RuntimeException($eligibility['change_block_message']);
        }

        $preview = $this->previewChange($booking, $requestedData);

        if (! $preview['has_changes']) {
            throw new \InvalidArgumentException('Belum ada perubahan yang dipilih. Ubah tanggal, tipe kamar, atau jumlah tamu terlebih dahulu.');
        }

        if (! $preview['is_available']) {
            throw new RoomNotAvailableException('Kamar tidak tersedia untuk tanggal atau tipe yang diminta.');
        }

        $resolvedType = $preview['detected_type'] ?? ($type ?: 'reschedule');

        $originalData = [
            'check_in' => $booking->check_in->format('Y-m-d'),
            'check_out' => $booking->check_out->format('Y-m-d'),
            'room_type_id' => $booking->room?->room_type_id,
            'room_id' => $booking->room_id,
            'guest_count' => $booking->guest_count,
            'total_amount' => $booking->total_amount,
        ];

        $notes = trim((string) ($requestedData['notes'] ?? ''));

        $storedRequestedData = [
            'check_in' => Carbon::parse($requestedData['check_in'])->format('Y-m-d'),
            'check_out' => Carbon::parse($requestedData['check_out'])->format('Y-m-d'),
            'room_type_id' => (int) $requestedData['room_type_id'],
            'room_type_name' => $preview['room_type_name'],
            'room_id' => $preview['available_room_id'],
            'guest_count' => (int) $requestedData['guest_count'],
            'addon_details' => $preview['addon_details'],
            'new_total' => $preview['new_total'],
        ];

        if ($notes !== '') {
            $storedRequestedData['notes'] = $notes;
        }

        return BookingChangeRequest::create([
            'booking_id' => $booking->id,
            'user_id' => $userId,
            'type' => $resolvedType,
            'original_data' => $originalData,
            'requested_data' => $storedRequestedData,
            'price_difference' => $preview['price_difference'],
            'status' => 'pending',
        ]);
    }

    /**
     * Member cancels their own pending change request before admin reviews it.
     */
    public function cancelPendingRequest(BookingChangeRequest $changeRequest, int $userId): void
    {
        DB::transaction(function () use ($changeRequest, $userId) {
            $locked = BookingChangeRequest::where('id', $changeRequest->id)->lockForUpdate()->firstOrFail();

            if ((int) $locked->user_id !== $userId) {
                throw new \RuntimeException('Anda tidak memiliki izin membatalkan pengajuan ini.');
            }

            if ($locked->status !== 'pending') {
                throw new \RuntimeException('Hanya pengajuan yang masih diproses yang dapat dibatalkan.');
            }

            $locked->update([
                'status' => 'cancelled',
                'processed_at' => now(),
            ]);
        });
    }

    /**
     * Preview cancellation request.
     */
    public function previewCancellation(Booking $booking): array
    {
        if ($booking->status !== BookingStatus::Confirmed) {
            throw new \RuntimeException('Hanya booking yang sudah dikonfirmasi yang dapat dibatalkan.');
        }

        // Aturan Refund Bertingkat:
        // H-3 atau lebih = 100% refund
        // H-1 atau H-2 = 50% refund
        // Di bawah batas cancel_min_days (default H-0 atau sudah lewat) = Tidak bisa batal
        $cancelMinDays = $this->cancelMinDaysBeforeCheckIn();
        $daysUntilCheckIn = (int) today()->startOfDay()->diffInDays($booking->check_in->copy()->startOfDay(), false);

        if ($daysUntilCheckIn < $cancelMinDays) {
            throw new \Exception("Pembatalan hanya dapat dilakukan maksimal H-{$cancelMinDays} sebelum tanggal check-in.");
        }

        $penaltyApplied = false;
        if ($daysUntilCheckIn >= 3) {
            $refundableAmount = (int) $booking->total_amount;
        } else {
            // H-1 atau H-2
            $refundableAmount = intdiv((int) $booking->total_amount, 2);
            $penaltyApplied = true;
        }

        return [
            'is_eligible' => true,
            'refundable_amount' => $refundableAmount,
            'penalty_applied' => $penaltyApplied,
            'points_to_return' => $booking->points_discount > 0,
        ];
    }

    /**
     * Submit cancellation request.
     */
    public function submitCancellation(Booking $booking, array $requestedData, int $userId): BookingChangeRequest
    {
        if ((int) $booking->user_id !== $userId) {
            throw new \RuntimeException('Anda tidak memiliki izin untuk membatalkan booking ini.');
        }

        if ($booking->changeRequests()->where('status', 'pending')->exists()) {
            throw new \RuntimeException('Anda sudah memiliki pengajuan yang sedang diproses (Pending).');
        }

        $preview = $this->previewCancellation($booking);

        $originalData = [
            'check_in' => $booking->check_in->format('Y-m-d'),
            'check_out' => $booking->check_out->format('Y-m-d'),
            'room_type_id' => $booking->room?->room_type_id,
            'room_id' => $booking->room_id,
            'guest_count' => $booking->guest_count,
            'total_amount' => $booking->total_amount,
            'points_discount' => $booking->points_discount,
        ];

        $requestedData['penalty_applied'] = $preview['penalty_applied'];

        return BookingChangeRequest::create([
            'booking_id' => $booking->id,
            'user_id' => $userId,
            'type' => 'cancellation',
            'original_data' => $originalData,
            'requested_data' => $requestedData,
            'price_difference' => -$preview['refundable_amount'],
            'status' => 'pending',
        ]);
    }

    /**
     * Admin approves the request.
     */
    public function approveRequest(BookingChangeRequest $request, int $adminId, ?string $notes = null): void
    {
        $pendingPaymentToTokenize = null;
        $updatedBooking = null;

        DB::transaction(function () use ($request, $adminId, $notes, &$pendingPaymentToTokenize, &$updatedBooking) {
            $lockedRequest = BookingChangeRequest::where('id', $request->id)->lockForUpdate()->firstOrFail();

            if ($lockedRequest->status !== 'pending') {
                throw new \RuntimeException('Pengajuan sudah diproses sebelumnya.');
            }

            $booking = Booking::where('id', $lockedRequest->booking_id)->lockForUpdate()->firstOrFail();

            if ($lockedRequest->type === 'cancellation') {
                if (! $booking->status->canTransitionTo(BookingStatus::Cancelled)) {
                    throw new \RuntimeException('Booking tidak dapat dibatalkan dari status saat ini.');
                }

                $fromStatus = $booking->status->value;
                $cancelReason = $lockedRequest->requested_data['reason'] ?? ($notes ?: 'Pengajuan pembatalan member disetujui admin');

                $booking->update([
                    'status' => BookingStatus::Cancelled->value,
                    'cancelled_at' => now(),
                    'cancellation_reason' => $cancelReason,
                    'cancelled_by_admin_id' => $adminId,
                ]);

                BookingStatusHistory::create([
                    'booking_id' => $booking->id,
                    'from_status' => $fromStatus,
                    'to_status' => BookingStatus::Cancelled->value,
                    'reason' => $cancelReason,
                    'actor_type' => 'admin',
                    'actor_id' => $adminId,
                    'created_at' => now(),
                ]);

                // Release promo quota (including consumed) & reverse redeemed loyalty points inside the same transaction
                app(PromotionService::class)->releaseForBooking($booking, true);
                if ($booking->points_discount > 0) {
                    $this->loyaltyPointService->reverseRedemptionForBooking($booking);
                }

                $lockedRequest->update([
                    'status' => 'approved',
                    'admin_notes' => $notes,
                    'processed_by_admin_id' => $adminId,
                    'processed_at' => now(),
                ]);

                return;
            }

            $requestedData = $lockedRequest->requested_data;
            $newCheckIn = Carbon::parse($requestedData['check_in']);
            $newCheckOut = Carbon::parse($requestedData['check_out']);
            $preferredRoomId = (int) ($requestedData['room_id'] ?? $booking->room_id);
            $requestedRoomTypeId = (int) ($requestedData['room_type_id'] ?? $booking->room?->room_type_id);

            // Lock preferred target room first; fall back to another sellable room of the same type if taken
            $room = $this->findAndLockAvailableRoomForChange(
                $preferredRoomId,
                $requestedRoomTypeId,
                $newCheckIn,
                $newCheckOut,
                $booking->id
            );

            $quote = $this->pricingService->calculateQuote($room->roomType, $newCheckIn, $newCheckOut);
            $addonTotal = (int) $booking->addons()->sum('subtotal');
            $recomputedNewTotal = max(0, $quote['subtotal'] + $addonTotal - (int) $booking->promotion_discount - (int) $booking->points_discount);
            $priceDifference = $recomputedNewTotal - (int) $booking->total_amount;
            $fromStatus = $booking->status->value;

            $booking->update([
                'check_in' => $newCheckIn,
                'check_out' => $newCheckOut,
                'nights' => $quote['nights'],
                'room_id' => $room->id,
                'room_type_name_snapshot' => $room->roomType->name,
                'room_name_snapshot' => $room->name,
                'guest_count' => $requestedData['guest_count'] ?? $booking->guest_count,
                'total_amount' => $recomputedNewTotal,
                'eligible_loyalty_amount' => $recomputedNewTotal,
                'subtotal' => $quote['subtotal'],
                'price_per_night_snapshot' => $quote['price_per_night'],
            ]);

            // Rebuild night prices for the new dates
            $booking->nightPrices()->delete();
            $nightPricesData = [];
            foreach ($quote['night_prices'] as $np) {
                $nightPricesData[] = [
                    'booking_id' => $booking->id,
                    'date' => $np['date'],
                    'price' => $np['price'],
                    'label' => $np['label'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            BookingNightPrice::insert($nightPricesData);

            // Create new payment attempt if there is a positive price difference
            if ($priceDifference > 0) {
                $attemptNo = ($booking->payments()->max('attempt_no') ?? 0) + 1;
                $providerOrderId = "{$booking->booking_code}-CHG-{$lockedRequest->id}-{$attemptNo}";

                $pendingPaymentToTokenize = Payment::create([
                    'booking_id' => $booking->id,
                    'provider' => 'midtrans',
                    'provider_order_id' => $providerOrderId,
                    'attempt_no' => $attemptNo,
                    'gross_amount' => $priceDifference,
                    'status' => PaymentStatus::Unpaid->value,
                ]);

                $booking->update([
                    'status' => BookingStatus::PendingPayment->value,
                    'payment_status' => PaymentStatus::Pending->value,
                    'payment_expires_at' => now()->addHours(24),
                ]);

                BookingStatusHistory::create([
                    'booking_id' => $booking->id,
                    'from_status' => $fromStatus,
                    'to_status' => BookingStatus::PendingPayment->value,
                    'reason' => 'Menunggu pembayaran selisih perubahan jadwal/kamar',
                    'actor_type' => 'admin',
                    'actor_id' => $adminId,
                    'created_at' => now(),
                ]);
            } else {
                BookingStatusHistory::create([
                    'booking_id' => $booking->id,
                    'from_status' => $fromStatus,
                    'to_status' => $booking->status->value,
                    'reason' => $lockedRequest->typeLabel() . ' disetujui admin',
                    'actor_type' => 'admin',
                    'actor_id' => $adminId,
                    'created_at' => now(),
                ]);
            }

            $requestedData['room_id'] = $room->id;

            $lockedRequest->update([
                'requested_data' => $requestedData,
                'price_difference' => $priceDifference,
                'status' => 'approved',
                'admin_notes' => $notes,
                'processed_by_admin_id' => $adminId,
                'processed_at' => now(),
            ]);

            $updatedBooking = $booking->fresh();
        });

        // Generate Midtrans Snap token AFTER transaction commits so DB lock is never held during external HTTP call
        if ($pendingPaymentToTokenize && $updatedBooking) {
            try {
                $this->paymentService->generateSnapTokenForPayment($pendingPaymentToTokenize, $updatedBooking, 'Selisih Perubahan Booking');
            } catch (\Throwable $e) {
                Log::warning('Snap token selisih perubahan booking akan dibuat saat pembayaran dibuka', [
                    'booking_id' => $updatedBooking->id,
                    'payment_id' => $pendingPaymentToTokenize->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Admin rejects the request.
     */
    public function rejectRequest(BookingChangeRequest $request, int $adminId, ?string $notes = null): void
    {
        DB::transaction(function () use ($request, $adminId, $notes) {
            $lockedRequest = BookingChangeRequest::where('id', $request->id)->lockForUpdate()->firstOrFail();

            if ($lockedRequest->status !== 'pending') {
                throw new \RuntimeException('Pengajuan sudah diproses sebelumnya.');
            }

            $lockedRequest->update([
                'status' => 'rejected',
                'admin_notes' => $notes,
                'processed_by_admin_id' => $adminId,
                'processed_at' => now(),
            ]);
        });
    }

    /**
     * Lock the preferred room if still available, or fall back to another sellable room of the requested type.
     */
    private function findAndLockAvailableRoomForChange(
        int $preferredRoomId,
        int $roomTypeId,
        Carbon $checkIn,
        Carbon $checkOut,
        int $excludeBookingId,
    ): Room {
        if ($preferredRoomId > 0) {
            $preferred = Room::with('roomType')
                ->sellable()
                ->where('id', $preferredRoomId)
                ->when($roomTypeId > 0, fn ($q) => $q->where('room_type_id', $roomTypeId))
                ->lockForUpdate()
                ->first();

            if ($preferred && $this->availabilityService->isRoomAvailable($preferred->id, $checkIn, $checkOut, $excludeBookingId)) {
                return $preferred;
            }
        }

        $candidates = Room::where('room_type_id', $roomTypeId)
            ->sellable()
            ->when($preferredRoomId > 0, fn ($q) => $q->where('id', '!=', $preferredRoomId))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id']);

        foreach ($candidates as $candidate) {
            $locked = Room::with('roomType')->where('id', $candidate->id)->lockForUpdate()->first();

            if ($locked && $this->availabilityService->isRoomAvailable($locked->id, $checkIn, $checkOut, $excludeBookingId)) {
                return $locked;
            }
        }

        throw new RoomNotAvailableException('Kamar untuk tipe dan tanggal yang diajukan sudah tidak tersedia lagi.');
    }
}

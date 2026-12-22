<?php

namespace App\Services;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\RoomNotAvailableException;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\PolicyVersion;
use App\Models\Room;
use App\Models\User;
use App\Support\Phone\PhoneNormalizer;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingService
{
    public function __construct(
        private AvailabilityService $availability,
        private PricingService $pricing,
        private DocumentSequenceService $sequence,
        private LoyaltyPointService $loyaltyService,
        private PromotionService $promotionService,
    ) {}

    /**
     * Create guest booking (no user_id).
     *
     * @return array{booking: Booking, raw_token: string}
     */
    public function createGuestBooking(array $data): array
    {
        return $this->createBooking($data, null);
    }

    /**
     * Create member booking (with user_id).
     *
     * @return array{booking: Booking, raw_token: string}
     */
    public function createMemberBooking(array $data, User $user): array
    {
        return $this->createBooking($data, $user);
    }

    /**
     * Expire a pending booking safely inside a transaction (with locking, promo release & loyalty reversal).
     * Never expires bookings that already have a settled payment (e.g., pending change-request difference).
     */
    public function expirePendingBooking(Booking $booking): bool
    {
        $expiredBooking = DB::transaction(function () use ($booking) {
            $locked = Booking::where('id', $booking->id)->lockForUpdate()->first();

            if (! $locked || $locked->status !== BookingStatus::PendingPayment) {
                return null;
            }

            // Protect bookings that already received a paid settlement (e.g. change-request price difference)
            if ($locked->payments()->where('status', PaymentStatus::Paid->value)->exists()) {
                return null;
            }

            $locked->update(['status' => BookingStatus::Expired]);

            BookingStatusHistory::create([
                'booking_id' => $locked->id,
                'from_status' => BookingStatus::PendingPayment->value,
                'to_status' => BookingStatus::Expired->value,
                'reason' => 'Batas waktu pembayaran terlampaui',
                'actor_type' => 'system',
                'created_at' => now(),
            ]);

            $this->promotionService->releaseForBooking($locked);
            $this->loyaltyService->reverseRedemptionForBooking($locked);

            return $locked;
        });

        if ($expiredBooking) {
            $booking->status = BookingStatus::Expired;

            return true;
        }

        return false;
    }

    /**
     * Proactively expire all overdue pending_payment bookings for a specific user.
     */
    public function expireOverduePendingBookingsForUser(int $userId): int
    {
        $overdue = Booking::where('user_id', $userId)
            ->where('status', BookingStatus::PendingPayment)
            ->whereNotNull('payment_expires_at')
            ->where('payment_expires_at', '<', now())
            ->get();

        $expiredCount = 0;

        foreach ($overdue as $booking) {
            if ($this->expirePendingBooking($booking)) {
                $expiredCount++;
            }
        }

        return $expiredCount;
    }

    /**
     * Compute the timestamp (in business timezone) after which a stay is considered ended
     * and eligible for automatic completion: check_out date + check_out_time + grace hours.
     */
    public function stayEndCutoffFor(Booking $booking): Carbon
    {
        $tz = config('app.timezone', 'Asia/Makassar');
        $checkOutTime = trim((string) config('booking.check_out_time', '13:00'));

        $hour = 13;
        $minute = 0;
        if (preg_match('/^(\d{1,2}):(\d{2})$/', $checkOutTime, $m)) {
            $hour = min(23, max(0, (int) $m[1]));
            $minute = min(59, max(0, (int) $m[2]));
        }

        $graceHours = max(0, (int) config('booking.auto_complete_grace_hours', 2));

        return Carbon::parse($booking->check_out->format('Y-m-d'), $tz)
            ->setTime($hour, $minute, 0)
            ->addHours($graceHours);
    }

    /**
     * Determine whether a booking is eligible to be automatically transitioned to Completed.
     */
    public function isEligibleForAutoComplete(Booking $booking, ?Carbon $now = null): bool
    {
        if (! config('booking.auto_complete_enabled', true)) {
            return false;
        }

        if ($booking->needs_attention) {
            return false;
        }

        $now = ($now ?? now())->copy()->timezone(config('app.timezone', 'Asia/Makassar'));
        $cutoff = $this->stayEndCutoffFor($booking);
        $graceHours = max(0, (int) config('booking.auto_complete_grace_hours', 2));

        if ($booking->status === BookingStatus::CheckedOut) {
            if ($now->gte($cutoff)) {
                return true;
            }

            if ($booking->checked_out_at && $now->gte($booking->checked_out_at->copy()->addHours($graceHours))) {
                return true;
            }

            return false;
        }

        if ($booking->status === BookingStatus::CheckedIn) {
            return $now->gte($cutoff);
        }

        if ($booking->status === BookingStatus::Confirmed && config('booking.auto_complete_confirmed', true)) {
            return $now->gte($cutoff);
        }

        return false;
    }

    /**
     * Safely transition an ended stay booking through the valid BookingStatus chain to Completed,
     * recording BookingStatusHistory + AuditLog and awarding loyalty points idempotently after commit.
     */
    public function autoCompleteBooking(Booking $booking): bool
    {
        if (! $this->isEligibleForAutoComplete($booking)) {
            return false;
        }

        $completedBooking = DB::transaction(function () use ($booking) {
            $locked = Booking::where('id', $booking->id)->lockForUpdate()->first();

            if (! $locked || ! $this->isEligibleForAutoComplete($locked)) {
                return null;
            }

            // Do not auto-complete if member still has an unresolved change/cancellation request
            if ($locked->changeRequests()->where('status', 'pending')->exists()) {
                return null;
            }

            $originalStatus = $locked->status;
            $now = now();
            $tz = config('app.timezone', 'Asia/Makassar');
            $scheduledCheckOutAt = $this->stayEndCutoffFor($locked)
                ->subHours(max(0, (int) config('booking.auto_complete_grace_hours', 2)));

            $steps = match ($originalStatus) {
                BookingStatus::Confirmed => [
                    [
                        'to' => BookingStatus::CheckedIn,
                        'reason' => 'Check-in dicatat otomatis oleh sistem saat penyelesaian masa menginap',
                    ],
                    [
                        'to' => BookingStatus::CheckedOut,
                        'reason' => 'Check-out dicatat otomatis setelah melewati batas waktu check-out',
                    ],
                    [
                        'to' => BookingStatus::Completed,
                        'reason' => 'Diselesaikan otomatis oleh sistem setelah masa menginap berakhir',
                    ],
                ],
                BookingStatus::CheckedIn => [
                    [
                        'to' => BookingStatus::CheckedOut,
                        'reason' => 'Check-out dicatat otomatis setelah melewati batas waktu check-out',
                    ],
                    [
                        'to' => BookingStatus::Completed,
                        'reason' => 'Diselesaikan otomatis oleh sistem setelah masa menginap berakhir',
                    ],
                ],
                BookingStatus::CheckedOut => [
                    [
                        'to' => BookingStatus::Completed,
                        'reason' => 'Diselesaikan otomatis oleh sistem setelah check-out',
                    ],
                ],
                default => [],
            };

            if (empty($steps)) {
                return null;
            }

            $currentStatus = $originalStatus;
            foreach ($steps as $step) {
                $nextStatus = $currentStatus->transitionTo($step['to']);

                BookingStatusHistory::create([
                    'booking_id' => $locked->id,
                    'from_status' => $currentStatus->value,
                    'to_status' => $nextStatus->value,
                    'reason' => $step['reason'],
                    'actor_type' => 'system',
                    'created_at' => $now,
                ]);

                $currentStatus = $nextStatus;
            }

            $updates = [
                'status' => BookingStatus::Completed->value,
                'completed_at' => $now,
            ];

            if (! $locked->checked_in_at) {
                $updates['checked_in_at'] = Carbon::parse($locked->check_in->format('Y-m-d'), $tz)->setTime(14, 0, 0);
            }
            if (! $locked->checked_out_at) {
                $updates['checked_out_at'] = $scheduledCheckOutAt->lte($now) ? $scheduledCheckOutAt : $now;
            }

            $locked->update($updates);

            AuditLog::record(
                action: 'booking_auto_completed',
                actorType: 'system',
                actorId: null,
                subjectType: 'booking',
                subjectId: $locked->id,
                before: ['status' => $originalStatus->value],
                after: ['status' => BookingStatus::Completed->value],
                metadata: [
                    'check_in' => $locked->check_in->format('Y-m-d'),
                    'check_out' => $locked->check_out->format('Y-m-d'),
                ],
            );

            return $locked->fresh();
        });

        if (! $completedBooking) {
            return false;
        }

        // Award loyalty points idempotently outside the status transaction
        $this->loyaltyService->awardForCompletedBooking($completedBooking);
        $booking->status = BookingStatus::Completed;

        return true;
    }

    /**
     * Proactively auto-complete ended stays for a specific user (fast-path indexed check).
     */
    public function autoCompleteEndedBookingsForUser(int $userId): int
    {
        return $this->runAutoCompleteBatch($userId);
    }

    /**
     * Auto-complete all ended stays across all users (used by scheduled Artisan command).
     */
    public function autoCompleteEndedBookings(bool $dryRun = false): int
    {
        return $this->runAutoCompleteBatch(null, $dryRun);
    }

    private function runAutoCompleteBatch(?int $userId = null, bool $dryRun = false): int
    {
        if (! config('booking.auto_complete_enabled', true)) {
            return 0;
        }

        $statuses = [
            BookingStatus::CheckedOut->value,
            BookingStatus::CheckedIn->value,
        ];

        if (config('booking.auto_complete_confirmed', true)) {
            $statuses[] = BookingStatus::Confirmed->value;
        }

        $graceHours = max(0, (int) config('booking.auto_complete_grace_hours', 2));
        $todayDate = today()->format('Y-m-d');

        $query = Booking::query()
            ->whereIn('status', $statuses)
            ->where('needs_attention', false)
            ->where(function ($q) use ($todayDate, $graceHours) {
                $q->whereDate('check_out', '<=', $todayDate)
                    ->orWhere(function ($q2) use ($graceHours) {
                        $q2->where('status', BookingStatus::CheckedOut->value)
                            ->whereNotNull('checked_out_at')
                            ->where('checked_out_at', '<=', now()->subHours($graceHours));
                    });
            })
            ->whereDoesntHave('changeRequests', fn ($q) => $q->where('status', 'pending'));

        if ($userId !== null) {
            $query->where('user_id', $userId);
        }

        $candidates = $query->get();
        $completedCount = 0;

        foreach ($candidates as $candidate) {
            if (! $this->isEligibleForAutoComplete($candidate)) {
                continue;
            }

            if ($dryRun) {
                $completedCount++;
                continue;
            }

            if ($this->autoCompleteBooking($candidate)) {
                $completedCount++;
            }
        }

        return $completedCount;
    }

    /**
     * Generate a per-intent idempotency key based on booking fingerprint.
     * This ensures different room/date/guest combinations produce different keys.
     */
    private function generateIntentKey(array $data): string
    {
        $fingerprint = implode('|', [
            $data['room_type_id'],
            $data['check_in'],
            $data['check_out'],
            $data['guest_count'] ?? 1,
            $data['guest_email'] ?? '',
        ]);

        return hash('sha256', $fingerprint . '|' . ($data['idempotency_key'] ?? ''));
    }

    /**
     * Core booking creation logic.
     *
     * @return array{booking: Booking, raw_token: string}
     */
    private function createBooking(array $data, ?User $user): array
    {
        $checkIn = Carbon::parse($data['check_in']);
        $checkOut = Carbon::parse($data['check_out']);
        $roomTypeId = $data['room_type_id'];
        $guestCount = $data['guest_count'] ?? 1;

        // Generate per-intent idempotency key (fingerprinted)
        $idempotencyKey = isset($data['idempotency_key']) ? $this->generateIntentKey($data) : null;

        $rawToken = Str::random(64);
        $tokenHash = hash('sha256', $rawToken);

        $booking = DB::transaction(function () use (
            $data, $user, $checkIn, $checkOut, $roomTypeId, $guestCount,
            $idempotencyKey, $tokenHash, &$rawToken
        ) {
            // Idempotency check INSIDE transaction to prevent TOCTOU race
            if ($idempotencyKey) {
                $existing = Booking::where('idempotency_key', $idempotencyKey)->lockForUpdate()->first();
                if ($existing) {
                    $rawToken = ''; // No new token for existing booking
                    return $existing;
                }
            }
            // Find and lock an available room
            $room = $this->findAndLockRoom($roomTypeId, $checkIn, $checkOut);

            // Assert availability after lock
            $this->availability->assertRoomAvailableForBooking(
                $room->id, $checkIn, $checkOut
            );

            // Load room type snapshot (jumlah tamu > kapasitas standar diperbolehkan dengan opsi Extra Bed)
            $roomType = $room->roomType;

            // Calculate price server-side with support for promo, points, and addons
            $promoCode = !empty($data['promo_code']) ? trim($data['promo_code']) : null;
            $usePoints = !empty($data['use_points']) && (bool) $data['use_points'];
            $addons = !empty($data['addons']) ? $data['addons'] : [];

            $quote = $this->pricing->calculateFullQuote(
                $roomType, $checkIn, $checkOut, $promoCode, $usePoints, $addons, $user
            );

            // Generate booking code
            $bookingCode = $this->sequence->generateBookingCode();

            // Get current policy
            $policy = PolicyVersion::current()->first();

            $isFree = ($quote['total_amount'] <= 0);

            // Create booking
            $booking = Booking::create([
                'booking_code' => $bookingCode,
                'idempotency_key' => $idempotencyKey,
                'user_id' => $user?->id,
                'room_id' => $room->id,
                'source' => BookingSource::Website->value,
                'status' => $isFree ? BookingStatus::Confirmed->value : BookingStatus::PendingPayment->value,
                'payment_status' => $isFree ? PaymentStatus::Paid->value : PaymentStatus::Unpaid->value,
                'check_in' => $checkIn->toDateString(),
                'check_out' => $checkOut->toDateString(),
                'nights' => $quote['nights'],
                'guest_count' => $guestCount,
                'guest_name' => $data['guest_name'],
                'guest_email' => $data['guest_email'] ?? null,
                'guest_whatsapp' => PhoneNormalizer::normalize($data['guest_whatsapp']),
                'arrival_estimate' => $data['arrival_estimate'] ?? null,
                'special_request' => $data['special_request'] ?? null,
                'room_type_name_snapshot' => $roomType->name,
                'room_name_snapshot' => $room->name,
                'price_per_night_snapshot' => $quote['price_per_night'],
                'subtotal' => $quote['subtotal'],
                'promotion_id' => $quote['promotion']?->id ?? null,
                'promotion_code_snapshot' => $quote['promotion']?->code ?? null,
                'promotion_discount' => $quote['promotion_discount'],
                'points_discount' => $quote['points_discount'],
                'points_redeemed' => $quote['points_redeemed'] ?? 0,
                'total_amount' => $quote['total_amount'],
                'currency' => 'IDR',
                'eligible_loyalty_amount' => $quote['eligible_loyalty_amount'],
                'payment_expires_at' => $isFree ? null : now()->addMinutes(config('booking.hold_minutes', 30)),
                'policy_version_id' => $policy?->id,
                'policy_accepted_at' => $policy ? now() : null,
                'guest_access_token_hash' => $tokenHash,
            ]);

            // Insert night prices snapshot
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
            \App\Models\BookingNightPrice::insert($nightPricesData);

            if (!empty($quote['addon_details'])) {
                $addonData = [];
                foreach ($quote['addon_details'] as $addon) {
                    $addonData[] = [
                        'booking_id' => $booking->id,
                        'addon_id' => $addon['addon_id'],
                        'quantity' => $addon['quantity'],
                        'unit_price' => $addon['unit_price'],
                        'subtotal' => $addon['subtotal'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
                \App\Models\BookingAddon::insert($addonData);
            }

            // Reserve or consume promo if any applied in the quote
            if (!empty($quote['promotion'])) {
                if ($isFree) {
                    $this->promotionService->consumeImmediatelyForBooking($quote['promotion'], $booking, $user);
                } else {
                    $this->promotionService->reserveForBooking($quote['promotion'], $booking, $user);
                }
            }

            // Redeem points if any were applied in the quote
            if ($quote['points_redeemed'] > 0 && $user) {
                $this->loyaltyService->redeemForBooking($user, $booking, $quote['points_redeemed']);
            }

            // Write status history
            BookingStatusHistory::create([
                'booking_id' => $booking->id,
                'from_status' => null,
                'to_status' => $isFree ? BookingStatus::Confirmed->value : BookingStatus::PendingPayment->value,
                'reason' => $isFree ? 'Booking gratis (diskon 100%) langsung terkonfirmasi' : 'Booking dibuat',
                'actor_type' => $user ? 'user' : 'system',
                'actor_id' => $user?->id,
                'created_at' => now(),
            ]);

            return $booking;
        });

        if ($booking->wasRecentlyCreated) {
            \App\Events\BookingCreated::dispatch($booking);
        }

        return ['booking' => $booking, 'raw_token' => $rawToken];
    }

    /**
     * Create manual booking by admin (walk-in, WhatsApp, phone, etc.).
     *
     * Expiry logic per source:
     * - Website: 30min hold (automatic expiry if unpaid)
     * - OTA (Booking.com, Agoda, Traveloka): confirmed reservation, no auto-expiry
     * - WhatsApp/Phone: admin chooses status; hold_until if provided
     * - Walk-in: typically confirmed immediately
     */
    public function createManualBooking(array $data, \App\Models\Admin $admin): Booking
    {
        $checkIn = Carbon::parse($data['check_in']);
        $checkOut = Carbon::parse($data['check_out']);
        $roomId = $data['room_id'];
        $guestCount = $data['guest_count'] ?? 1;

        $booking = DB::transaction(function () use ($data, $admin, $checkIn, $checkOut, $roomId, $guestCount) {
            $room = Room::where('id', $roomId)->lockForUpdate()->firstOrFail();
            $this->availability->assertRoomAvailableForBooking($room->id, $checkIn, $checkOut);

            $roomType = $room->roomType;
            $pricePerNight = $data['price_per_night'] ?? $roomType->base_price;
            $nights = $this->pricing->calculateNights($checkIn, $checkOut);
            $subtotal = $nights * $pricePerNight;
            $totalAmount = $subtotal;

            $addonTotal = 0;
            $addonDetails = [];
            if (!empty($data['addons'])) {
                foreach ($data['addons'] as $item) {
                    $addon = \App\Models\Addon::active()->findOrFail($item['addon_id']);
                    $addonSubtotal = $addon->price * $item['quantity'];
                    $addonTotal += $addonSubtotal;
                    $addonDetails[] = [
                        'addon_id' => $addon->id,
                        'quantity' => $item['quantity'],
                        'unit_price' => $addon->price,
                        'subtotal' => $addonSubtotal,
                    ];
                }
            }
            $totalAmount += $addonTotal;

            $bookingCode = $this->sequence->generateBookingCode();

            $source = $data['source'];
            $paymentStatus = $data['payment_status'] ?? 'unpaid';
            $isPaid = $paymentStatus === 'paid';

            // Determine booking status and expiry based on source
            $status = $this->determineManualBookingStatus($source, $isPaid);
            $paymentExpiresAt = $this->determineManualBookingExpiry($source, $isPaid, $data);

            $linkedUserId = ! empty($data['user_id']) ? (int) $data['user_id'] : null;

            $booking = Booking::create([
                'booking_code' => $bookingCode,
                'user_id' => $linkedUserId,
                'room_id' => $room->id,
                'created_by_admin_id' => $admin->id,
                'source' => $source,
                'status' => $status,
                'payment_status' => $paymentStatus,
                'check_in' => $checkIn->toDateString(),
                'check_out' => $checkOut->toDateString(),
                'nights' => $nights,
                'guest_count' => $guestCount,
                'guest_name' => $data['guest_name'],
                'guest_email' => $data['guest_email'] ?? null,
                'guest_whatsapp' => PhoneNormalizer::normalize($data['guest_whatsapp']),
                'room_type_name_snapshot' => $roomType->name,
                'room_name_snapshot' => $room->name,
                'price_per_night_snapshot' => $pricePerNight,
                'subtotal' => $subtotal,
                'total_amount' => $totalAmount,
                'currency' => 'IDR',
                'eligible_loyalty_amount' => $totalAmount,
                'internal_notes' => $data['internal_notes'] ?? null,
                'payment_expires_at' => $paymentExpiresAt,
            ]);

            // Insert night prices snapshot for manual booking
            $nightPricesData = [];
            for ($i = 0; $i < $nights; $i++) {
                $nightPricesData[] = [
                    'booking_id' => $booking->id,
                    'date' => $checkIn->copy()->addDays($i)->format('Y-m-d'),
                    'price' => $pricePerNight,
                    'label' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            \App\Models\BookingNightPrice::insert($nightPricesData);

            if (!empty($addonDetails)) {
                $addonData = [];
                foreach ($addonDetails as $addon) {
                    $addonData[] = [
                        'booking_id' => $booking->id,
                        'addon_id' => $addon['addon_id'],
                        'quantity' => $addon['quantity'],
                        'unit_price' => $addon['unit_price'],
                        'subtotal' => $addon['subtotal'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
                \App\Models\BookingAddon::insert($addonData);
            }

            if ($isPaid) {
                \App\Models\Payment::create([
                    'booking_id' => $booking->id,
                    'provider' => 'manual',
                    'provider_order_id' => "{$bookingCode}-MANUAL-1",
                    'attempt_no' => 1,
                    'gross_amount' => $totalAmount,
                    'status' => PaymentStatus::Paid->value,
                    'payment_type' => $source,
                    'paid_at' => now(),
                ]);
            }

            BookingStatusHistory::create([
                'booking_id' => $booking->id,
                'from_status' => null,
                'to_status' => $status,
                'reason' => 'Booking manual oleh admin',
                'actor_type' => 'admin',
                'actor_id' => $admin->id,
                'created_at' => now(),
            ]);

            return $booking;
        });

        if ($booking->wasRecentlyCreated) {
            \App\Events\BookingCreated::dispatch($booking);
        }

        return $booking;
    }

    /**
     * Determine initial status for manual booking based on source and payment.
     */
    private function determineManualBookingStatus(string $source, bool $isPaid): string
    {
        // If already paid, always confirmed
        if ($isPaid) {
            return BookingStatus::Confirmed->value;
        }

        // OTA bookings are confirmed reservations (payment handled externally)
        $otaSources = [
            BookingSource::BookingCom->value,
            BookingSource::Agoda->value,
            BookingSource::Traveloka->value,
        ];

        if (in_array($source, $otaSources)) {
            return BookingStatus::Confirmed->value;
        }

        // Walk-in without payment is unusual but still confirmed (guest is physically present)
        if ($source === BookingSource::WalkIn->value) {
            return BookingStatus::Confirmed->value;
        }

        // WhatsApp/Phone/Website unpaid: pending_payment with hold
        return BookingStatus::PendingPayment->value;
    }

    /**
     * Determine payment expiry for manual booking.
     * Non-website sources should NOT auto-expire after 30 minutes.
     */
    private function determineManualBookingExpiry(string $source, bool $isPaid, array $data): ?string
    {
        // Paid bookings don't expire
        if ($isPaid) {
            return null;
        }

        // OTA and walk-in: no automatic expiry
        $noExpirySources = [
            BookingSource::BookingCom->value,
            BookingSource::Agoda->value,
            BookingSource::Traveloka->value,
            BookingSource::WalkIn->value,
        ];

        if (in_array($source, $noExpirySources)) {
            return null;
        }

        // Admin provides custom hold duration (in minutes)
        if (!empty($data['hold_minutes'])) {
            return now()->addMinutes((int) $data['hold_minutes'])->toDateTimeString();
        }

        // WhatsApp/Phone: longer hold (24 hours default for admin-created bookings)
        if (in_array($source, [BookingSource::Whatsapp->value, BookingSource::Phone->value])) {
            return now()->addHours(24)->toDateTimeString();
        }

        // Website source (rare for manual): standard 30 minute hold
        return now()->addMinutes(config('booking.hold_minutes', 30))->toDateTimeString();
    }

    /**
     * Find first available room and lock it.
     */
    private function findAndLockRoom(int $roomTypeId, Carbon $checkIn, Carbon $checkOut): Room
    {
        $candidateRooms = Room::where('room_type_id', $roomTypeId)
            ->sellable()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        foreach ($candidateRooms as $candidate) {
            // Lock the room row
            $lockedRoom = Room::where('id', $candidate->id)->lockForUpdate()->first();

            if ($lockedRoom && $this->availability->isRoomAvailable($lockedRoom->id, $checkIn, $checkOut)) {
                return $lockedRoom;
            }
        }

        throw new RoomNotAvailableException(
            'Tidak ada kamar tersedia untuk tanggal yang dipilih.'
        );
    }
}

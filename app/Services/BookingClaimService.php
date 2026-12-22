<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Support\Collection;

class BookingClaimService
{
    public function __construct(
        private LoyaltyPointService $loyaltyService,
    ) {}

    public function getClaimableBookings(User $user): Collection
    {
        if (!$user->hasVerifiedEmail()) {
            return collect();
        }

        return Booking::whereNull('user_id')
            ->where('guest_email', strtolower($user->email))
            ->get();
    }

    public function countClaimableBookings(User $user): int
    {
        if (! $user->hasVerifiedEmail()) {
            return 0;
        }

        return Booking::whereNull('user_id')
            ->where('guest_email', strtolower($user->email))
            ->count();
    }

    public function claimByEmail(User $user, Booking $booking): void
    {
        if (!$user->hasVerifiedEmail()) {
            throw new \RuntimeException('Email harus terverifikasi untuk mengklaim booking.');
        }

        $claimedBooking = \Illuminate\Support\Facades\DB::transaction(function () use ($user, $booking) {
            $locked = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();

            if ($locked->user_id !== null) {
                throw new \RuntimeException('Booking sudah diklaim.');
            }

            if (empty($locked->guest_email) || strtolower($user->email) !== strtolower($locked->guest_email)) {
                throw new \RuntimeException('Email tidak cocok dengan booking.');
            }

            $locked->update([
                'user_id' => $user->id,
                'claimed_at' => now(),
                'claim_method' => 'email_match',
            ]);

            return $locked->fresh();
        });

        // Award loyalty points idempotently outside the claim transaction if the booking is already completed
        if ($claimedBooking) {
            $this->loyaltyService->awardForCompletedBooking($claimedBooking);
        }
    }
}

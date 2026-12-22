<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use App\Services\BookingClaimService;

class MemberNavBadges
{
    /**
     * Compute navigation dot badges for the member area (2 lightweight queries).
     *
     * @return array{bookings: bool, profile: bool}
     */
    public static function for(?User $user): array
    {
        if (! $user) {
            return [
                'bookings' => false,
                'profile' => false,
            ];
        }

        $hasPendingPayment = Booking::where('user_id', $user->id)
            ->where('status', BookingStatus::PendingPayment->value)
            ->where(function ($q) {
                $q->whereNull('payment_expires_at')
                    ->orWhere('payment_expires_at', '>', now());
            })
            ->exists();

        $hasClaimable = app(BookingClaimService::class)->countClaimableBookings($user) > 0;

        return [
            'bookings' => $hasPendingPayment || $hasClaimable,
            'profile' => empty($user->whatsapp),
        ];
    }
}

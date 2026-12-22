<?php

namespace App\Listeners;

use App\Enums\BookingStatus;
use App\Events\BookingCancelled;
use App\Mail\BookingCancelledMail;
use App\Services\EmailDispatcher;

class SendBookingCancelledListener
{
    public function __construct(
        private EmailDispatcher $emailDispatcher,
    ) {}

    public function handle(BookingCancelled $event): void
    {
        $booking = $event->booking;

        // Do not send cancellation email for unpaid/expired bookings
        if ($booking->status === BookingStatus::Expired) {
            return;
        }

        if (empty($booking->guest_email) || $booking->cancellation_email_sent_at !== null) {
            return;
        }

        $this->emailDispatcher->sendOnce(
            type: 'booking_cancelled',
            recipient: $booking->guest_email,
            mailable: new BookingCancelledMail($booking),
            dedupeKey: "booking_cancelled:booking:{$booking->id}",
            booking: $booking,
        );
    }
}

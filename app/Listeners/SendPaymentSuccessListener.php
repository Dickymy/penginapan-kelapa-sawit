<?php

namespace App\Listeners;

use App\Events\PaymentConfirmed;
use App\Mail\PaymentSuccessMail;
use App\Services\EmailDispatcher;

class SendPaymentSuccessListener
{
    public function __construct(
        private EmailDispatcher $emailDispatcher,
    ) {}

    public function handle(PaymentConfirmed $event): void
    {
        $booking = $event->booking;

        if (empty($booking->guest_email) || $booking->payment_email_sent_at !== null) {
            return;
        }

        $this->emailDispatcher->sendOnce(
            type: 'payment_success',
            recipient: $booking->guest_email,
            mailable: new PaymentSuccessMail($booking),
            dedupeKey: "payment_success:booking:{$booking->id}",
            booking: $booking,
        );
    }
}

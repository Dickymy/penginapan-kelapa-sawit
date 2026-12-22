<?php

namespace App\Mail;

use App\Mail\Concerns\TracksEmailDelivery;
use App\Models\Booking;
use App\Support\MailContext;
use App\Support\MailDateFormatter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

/**
 * Legacy mailable kept for backwards compatibility; automatic dispatch on
 * pending_payment has been replaced by PaymentReminderMail & PaymentSuccessMail.
 */
class BookingConfirmationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels, TracksEmailDelivery;

    public function __construct(public Booking $booking) {}

    public function envelope(): Envelope
    {
        return $this->buildEnvelope('Rincian pesanan · ' . $this->booking->booking_code);
    }

    public function content(): Content
    {
        $booking = $this->booking;

        $payUrl = URL::temporarySignedRoute(
            'booking.pay',
            now()->addHours(2),
            ['bookingCode' => $booking->booking_code]
        );

        return new Content(
            view: 'mail.booking-confirmation',
            text: 'mail.text.booking-confirmation',
            with: [
                'property' => MailContext::property(),
                'firstName' => MailContext::firstName($booking->guest_name),
                'checkInFormatted' => MailDateFormatter::fullDate($booking->check_in),
                'checkOutFormatted' => MailDateFormatter::fullDate($booking->check_out),
                'payUrl' => $payUrl,
                'preheader' => "Rincian pesanan {$booking->booking_code} ({$booking->room_type_name_snapshot}).",
            ],
        );
    }
}

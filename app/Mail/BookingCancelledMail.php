<?php

namespace App\Mail;

use App\Enums\PaymentStatus;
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

class BookingCancelledMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels, TracksEmailDelivery;

    public function __construct(public Booking $booking) {}

    public function envelope(): Envelope
    {
        return $this->buildEnvelope(
            'Booking ' . $this->booking->booking_code . ' dibatalkan'
        );
    }

    public function content(): Content
    {
        $booking = $this->booking;
        $wasPaid = $booking->isPaid()
            || $booking->payments()->where('status', PaymentStatus::Paid->value)->exists();

        return new Content(
            view: 'mail.booking-cancelled',
            text: 'mail.text.booking-cancelled',
            with: [
                'property' => MailContext::property(),
                'firstName' => MailContext::firstName($booking->guest_name),
                'checkInFormatted' => MailDateFormatter::fullDate($booking->check_in),
                'checkOutFormatted' => MailDateFormatter::fullDate($booking->check_out),
                'wasPaid' => $wasPaid,
                'roomsUrl' => route('rooms.index'),
                'preheader' => "Pesanan {$booking->booking_code} ({$booking->room_type_name_snapshot}) telah dibatalkan.",
            ],
        );
    }
}

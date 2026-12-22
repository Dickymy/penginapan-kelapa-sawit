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

class PaymentSuccessMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels, TracksEmailDelivery;

    public function __construct(public Booking $booking) {}

    public function envelope(): Envelope
    {
        $dateRange = MailDateFormatter::subjectRange($this->booking->check_in, $this->booking->check_out);

        return $this->buildEnvelope(
            "Pembayaran diterima · {$this->booking->booking_code} · {$dateRange}"
        );
    }

    public function content(): Content
    {
        $booking = $this->booking;
        $property = MailContext::property();

        $invoiceUrl = URL::temporarySignedRoute(
            'booking.invoice',
            now()->addDays(30),
            ['bookingCode' => $booking->booking_code]
        );

        $detailUrl = $booking->user_id
            ? route('member.bookings.show', $booking)
            : URL::temporarySignedRoute(
                'booking.guest.detail',
                now()->addDays(30),
                ['bookingCode' => $booking->booking_code]
            );

        $checkInFormatted = MailDateFormatter::fullDate($booking->check_in);
        $checkOutFormatted = MailDateFormatter::fullDate($booking->check_out);

        return new Content(
            view: 'mail.payment-success',
            text: 'mail.text.payment-success',
            with: [
                'property' => $property,
                'firstName' => MailContext::firstName($booking->guest_name),
                'checkInFormatted' => $checkInFormatted,
                'checkOutFormatted' => $checkOutFormatted,
                'invoiceUrl' => $invoiceUrl,
                'detailUrl' => $detailUrl,
                'preheader' => "Kamar {$booking->room_type_name_snapshot} sudah diamankan untuk {$checkInFormatted} ({$booking->nights} malam).",
            ],
        );
    }
}

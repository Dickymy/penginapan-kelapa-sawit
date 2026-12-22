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

class PaymentReminderMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels, TracksEmailDelivery;

    public function __construct(public Booking $booking) {}

    public function envelope(): Envelope
    {
        return $this->buildEnvelope(
            'Pembayaran booking ' . $this->booking->booking_code . ' belum selesai'
        );
    }

    public function content(): Content
    {
        $booking = $this->booking;
        $expiresAt = $booking->payment_expires_at;
        $remainingMinutes = $expiresAt ? max(1, (int) now()->diffInMinutes($expiresAt, false)) : null;

        $payUrl = URL::temporarySignedRoute(
            'booking.pay',
            $expiresAt && $expiresAt->isFuture() ? $expiresAt->copy()->addMinutes(5) : now()->addMinutes(30),
            ['bookingCode' => $booking->booking_code]
        );

        return new Content(
            view: 'mail.payment-reminder',
            text: 'mail.text.payment-reminder',
            with: [
                'property' => MailContext::property(),
                'firstName' => MailContext::firstName($booking->guest_name),
                'checkInFormatted' => MailDateFormatter::fullDate($booking->check_in),
                'checkOutFormatted' => MailDateFormatter::fullDate($booking->check_out),
                'dateRange' => MailDateFormatter::subjectRange($booking->check_in, $booking->check_out),
                'expiresAtFormatted' => $expiresAt ? MailDateFormatter::dateTimeWita($expiresAt) : null,
                'remainingMinutes' => $remainingMinutes,
                'payUrl' => $payUrl,
                'preheader' => "Selesaikan pembayaran {$booking->formatted_total} agar kamar {$booking->room_type_name_snapshot} tetap tersimpan.",
            ],
        );
    }
}

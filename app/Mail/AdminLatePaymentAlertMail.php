<?php

namespace App\Mail;

use App\Mail\Concerns\TracksEmailDelivery;
use App\Models\Booking;
use App\Models\Payment;
use App\Support\MailContext;
use App\Support\MailDateFormatter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdminLatePaymentAlertMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels, TracksEmailDelivery;

    public function __construct(
        public Booking $booking,
        public Payment $payment,
        public string $reason = 'late_payment_after_booking_expired',
    ) {}

    public function envelope(): Envelope
    {
        return $this->buildEnvelope(
            'Perlu tindakan: pembayaran terlambat · ' . $this->booking->booking_code
        );
    }

    public function content(): Content
    {
        $booking = $this->booking;
        $reasonLabel = match ($this->reason) {
            'late_payment_after_booking_cancelled' => 'Pembayaran masuk setelah booking dibatalkan',
            default => 'Pembayaran masuk setelah batas waktu hold (expired)',
        };

        return new Content(
            view: 'mail.admin.late-payment-alert',
            text: 'mail.text.admin.late-payment-alert',
            with: [
                'property' => MailContext::property(),
                'reasonLabel' => $reasonLabel,
                'amountFormatted' => MailDateFormatter::rupiah((int) $this->payment->amount),
                'paidAtFormatted' => MailDateFormatter::dateTimeWita($this->payment->paid_at ?? now()),
                'checkInFormatted' => MailDateFormatter::fullDate($booking->check_in),
                'checkOutFormatted' => MailDateFormatter::fullDate($booking->check_out),
                'adminBookingUrl' => route('admin.bookings.show', $booking),
                'preheader' => "Pembayaran {$booking->formatted_total} diterima untuk {$booking->booking_code} yang sudah {$booking->status->label()}.",
            ],
        );
    }
}

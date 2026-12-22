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

class CheckinReminderMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels, TracksEmailDelivery;

    public function __construct(public Booking $booking) {}

    protected function unsubscribeUrl(): ?string
    {
        return $this->makeBookingUnsubscribeUrl($this->booking);
    }

    public function envelope(): Envelope
    {
        $property = MailContext::property();
        $subjectPrefix = $property['check_in_time']
            ? "Besok check-in mulai {$property['check_in_time']} WITA"
            : 'Besok jadwal menginap Anda';

        return $this->buildEnvelope(
            "{$subjectPrefix} · {$this->booking->booking_code}"
        );
    }

    public function content(): Content
    {
        $booking = $this->booking;
        $property = MailContext::property();

        $detailUrl = $booking->user_id
            ? route('member.bookings.show', $booking)
            : URL::temporarySignedRoute(
                'booking.guest.detail',
                now()->addDays(14),
                ['bookingCode' => $booking->booking_code]
            );

        $checkInFormatted = MailDateFormatter::fullDate($booking->check_in);

        return new Content(
            view: 'mail.checkin-reminder',
            text: 'mail.text.checkin-reminder',
            with: [
                'property' => $property,
                'firstName' => MailContext::firstName($booking->guest_name),
                'checkInFormatted' => $checkInFormatted,
                'checkOutFormatted' => MailDateFormatter::fullDate($booking->check_out),
                'detailUrl' => $detailUrl,
                'unsubscribeUrl' => $this->unsubscribeUrl(),
                'preheader' => $property['check_in_time']
                    ? "Kamar {$booking->room_type_name_snapshot} siap untuk check-in besok, {$checkInFormatted} mulai {$property['check_in_time']} WITA."
                    : "Kamar {$booking->room_type_name_snapshot} siap untuk menginap besok, {$checkInFormatted}. Jam tiba fleksibel.",
            ],
        );
    }
}

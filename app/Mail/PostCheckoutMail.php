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

class PostCheckoutMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels, TracksEmailDelivery;

    public function __construct(public Booking $booking) {}

    protected function unsubscribeUrl(): ?string
    {
        return $this->makeBookingUnsubscribeUrl($this->booking);
    }

    public function envelope(): Envelope
    {
        return $this->buildEnvelope('Bagaimana menginap Anda di Kelapa Sawit?');
    }

    public function content(): Content
    {
        $booking = $this->booking;
        $property = MailContext::property();

        $reviewUrl = $booking->user_id
            ? route('member.reviews.create', $booking)
            : ($property['whatsapp_url'] ?? route('contact.create'));

        return new Content(
            view: 'mail.post-checkout',
            text: 'mail.text.post-checkout',
            with: [
                'property' => $property,
                'firstName' => MailContext::firstName($booking->guest_name),
                'dateRange' => MailDateFormatter::subjectRange($booking->check_in, $booking->check_out),
                'reviewUrl' => $reviewUrl,
                'hasMemberAccount' => $booking->user_id !== null,
                'unsubscribeUrl' => $this->unsubscribeUrl(),
                'preheader' => 'Terima kasih sudah menginap. Ceritakan singkat pengalaman Anda di kamar kami.',
            ],
        );
    }
}

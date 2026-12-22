<?php

namespace App\Mail;

use App\Mail\Concerns\TracksEmailDelivery;
use App\Support\MailContext;
use App\Support\MailDateFormatter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TestEmailMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels, TracksEmailDelivery;

    public function __construct(
        public string $requestedBy = 'CLI',
    ) {}

    public function envelope(): Envelope
    {
        return $this->buildEnvelope('Uji kirim email · ' . MailDateFormatter::dateTimeWita(now()));
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.admin.test-email',
            text: 'mail.text.admin.test-email',
            with: [
                'property' => MailContext::property(),
                'mailer' => (string) config('mail.default'),
                'fromAddress' => (string) config('mail.from.address'),
                'sentAtWita' => MailDateFormatter::dateTimeWita(now()),
                'preheader' => 'Email percobaan untuk memastikan konfigurasi pengiriman berjalan normal.',
            ],
        );
    }
}

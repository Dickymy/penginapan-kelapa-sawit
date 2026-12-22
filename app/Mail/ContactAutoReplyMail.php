<?php

namespace App\Mail;

use App\Mail\Concerns\TracksEmailDelivery;
use App\Models\ContactMessage;
use App\Support\MailContext;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ContactAutoReplyMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels, TracksEmailDelivery;

    public function __construct(public ContactMessage $contactMessage) {}

    public function envelope(): Envelope
    {
        return $this->buildEnvelope('Pesan Anda sudah kami terima');
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.contact-auto-reply',
            text: 'mail.text.contact-auto-reply',
            with: [
                'property' => MailContext::property(),
                'firstName' => MailContext::firstName($this->contactMessage->name),
                'preheader' => "Kami sudah menerima pesan Anda tentang \"{$this->contactMessage->subject}\".",
            ],
        );
    }
}

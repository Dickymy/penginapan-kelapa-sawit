<?php

namespace App\Mail;

use App\Mail\Concerns\TracksEmailDelivery;
use App\Models\Admin;
use App\Support\MailContext;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdminNewLoginAlertMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels, TracksEmailDelivery;

    public function __construct(
        public Admin $admin,
        public string $ipAddress,
        public string $userAgent,
        public string $loginTimeWita,
    ) {}

    public function envelope(): Envelope
    {
        return $this->buildEnvelope('Login admin dari IP baru · ' . $this->ipAddress);
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.admin.new-login-alert',
            text: 'mail.text.admin.new-login-alert',
            with: [
                'property' => MailContext::property(),
                'firstName' => MailContext::firstName($this->admin->name, 'Admin'),
                'securityUrl' => route('admin.security.index'),
                'preheader' => "Akun admin masuk dari IP {$this->ipAddress} pada {$this->loginTimeWita}.",
            ],
        );
    }
}

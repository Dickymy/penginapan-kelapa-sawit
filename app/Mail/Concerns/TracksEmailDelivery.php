<?php

namespace App\Mail\Concerns;

use App\Models\Booking;
use App\Models\EmailLog;
use App\Models\Setting;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

trait TracksEmailDelivery
{
    public ?int $emailLogId = null;

    public int $tries = 3;

    /**
     * Backoff intervals in seconds: 1 min, 5 min, 15 min.
     *
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [60, 300, 900];
    }

    public function retryUntil(): \DateTime
    {
        return now()->addHours(6);
    }

    public function withEmailLogId(int $emailLogId): static
    {
        $this->emailLogId = $emailLogId;

        return $this;
    }

    /**
     * Override in non-essential booking Mailables (reminders, review requests)
     * to return a signed one-click unsubscribe URL.
     */
    protected function unsubscribeUrl(): ?string
    {
        return null;
    }

    /**
     * Helper to generate a signed unsubscribe URL for a booking.
     */
    protected function makeBookingUnsubscribeUrl(Booking $booking): string
    {
        return URL::temporarySignedRoute(
            'email.unsubscribe',
            now()->addDays(60),
            ['bookingCode' => $booking->booking_code]
        );
    }

    /**
     * Build a consistent Envelope using configured display name and Reply-To.
     */
    protected function buildEnvelope(string $subject): Envelope
    {
        $fromAddress = (string) config('mail.from.address', 'noreply@penginapankelapasawit.biz.id');
        $fromName = trim((string) Setting::get('email', 'from_name', ''))
            ?: (string) config('mail.from.name', 'Penginapan Kelapa Sawit');

        $replyToEmail = trim((string) Setting::get('email', 'reply_to_email', 'penginapankelapasawit@gmail.com'));
        $replyTo = [];

        if ($replyToEmail !== '' && filter_var($replyToEmail, FILTER_VALIDATE_EMAIL)) {
            $replyTo[] = new Address($replyToEmail, $fromName);
        }

        return new Envelope(
            from: new Address($fromAddress, $fromName),
            replyTo: $replyTo,
            subject: $subject,
        );
    }

    public function headers(): Headers
    {
        $text = [];

        if ($this->emailLogId !== null) {
            $text['X-Email-Log-Id'] = (string) $this->emailLogId;
        }

        $unsubscribeUrl = $this->unsubscribeUrl();
        if (filled($unsubscribeUrl)) {
            $text['List-Unsubscribe'] = "<{$unsubscribeUrl}>";
            $text['List-Unsubscribe-Post'] = 'List-Unsubscribe=One-Click';
        }

        return new Headers(text: $text);
    }

    public function failed(\Throwable $exception): void
    {
        if ($this->emailLogId === null) {
            return;
        }

        EmailLog::where('id', $this->emailLogId)->update([
            'status' => EmailLog::STATUS_FAILED,
            'failed_at' => now(),
            'error' => Str::limit($exception->getMessage(), 1000),
        ]);
    }
}

<?php

namespace App\Mail;

use App\Mail\Concerns\TracksEmailDelivery;
use App\Models\Review;
use App\Support\MailContext;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Legacy single-review notification mailable kept for backwards compatibility;
 * automatic per-review dispatch has been replaced by daily AdminReviewDigestMail.
 */
class NewReviewNotificationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels, TracksEmailDelivery;

    public function __construct(public Review $review) {}

    public function envelope(): Envelope
    {
        $this->review->loadMissing('booking');
        $guestName = $this->review->booking?->guest_name ?? 'Tamu';

        return $this->buildEnvelope('Ulasan baru dari ' . $guestName);
    }

    public function content(): Content
    {
        $this->review->loadMissing('booking');

        return new Content(
            view: 'mail.admin.new_review',
            text: 'mail.text.admin.new_review',
            with: [
                'property' => MailContext::property(),
                'reviewsUrl' => route('admin.reviews.index'),
                'preheader' => "Rating {$this->review->rating}/5 dari " . ($this->review->booking?->guest_name ?? 'Tamu') . '.',
            ],
        );
    }
}

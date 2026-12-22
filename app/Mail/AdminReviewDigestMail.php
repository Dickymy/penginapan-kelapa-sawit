<?php

namespace App\Mail;

use App\Mail\Concerns\TracksEmailDelivery;
use App\Support\MailContext;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdminReviewDigestMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels, TracksEmailDelivery;

    /**
     * @param  array<int, array{guest_name: string, booking_code: string, room_type: string, rating: int, title: ?string, comment: string, created_at_wita: string}>  $reviews
     */
    public function __construct(
        public array $reviews,
        public string $dateLabel,
        public float $averageRating,
    ) {}

    public function envelope(): Envelope
    {
        $count = count($this->reviews);

        return $this->buildEnvelope("{$count} ulasan baru · {$this->dateLabel}");
    }

    public function content(): Content
    {
        $count = count($this->reviews);

        return new Content(
            view: 'mail.admin.review-digest',
            text: 'mail.text.admin.review-digest',
            with: [
                'property' => MailContext::property(),
                'count' => $count,
                'averageRatingFormatted' => number_format($this->averageRating, 1, ',', '.'),
                'reviewsUrl' => route('admin.reviews.index'),
                'preheader' => "Ringkasan {$count} ulasan tamu baru (rata-rata {$this->averageRating}/5) yang menunggu moderasi.",
            ],
        );
    }
}

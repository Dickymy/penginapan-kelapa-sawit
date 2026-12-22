<?php

namespace App\Mail;

use App\Mail\Concerns\TracksEmailDelivery;
use App\Models\BookingChangeRequest;
use App\Support\MailContext;
use App\Support\MailDateFormatter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

class BookingChangeResultMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels, TracksEmailDelivery;

    public function __construct(public BookingChangeRequest $changeRequest) {}

    public function envelope(): Envelope
    {
        $statusLabel = $this->changeRequest->status === 'approved' ? 'disetujui' : 'ditolak';
        $code = $this->changeRequest->booking?->booking_code ?? ('#' . $this->changeRequest->booking_id);
        $kind = $this->changeRequest->type === 'cancellation' ? 'Pengajuan pembatalan' : 'Perubahan booking';

        return $this->buildEnvelope("{$kind} {$statusLabel} · {$code}");
    }

    public function content(): Content
    {
        $req = $this->changeRequest;
        $req->loadMissing(['booking', 'user']);
        $booking = $req->booking;

        $isApproved = $req->status === 'approved';
        $priceDiff = (int) $req->price_difference;

        $payUrl = null;
        if ($isApproved && $priceDiff > 0 && $booking) {
            $payUrl = URL::temporarySignedRoute(
                'booking.pay',
                now()->addHours(24),
                ['bookingCode' => $booking->booking_code]
            );
        }

        $detailUrl = $booking
            ? ($booking->user_id
                ? route('member.bookings.show', $booking)
                : URL::temporarySignedRoute('booking.guest.detail', now()->addDays(30), ['bookingCode' => $booking->booking_code]))
            : route('booking.my');

        $guestName = $req->user?->name ?? $booking?->guest_name ?? 'Tamu';
        $code = $booking?->booking_code ?? '-';

        return new Content(
            view: 'mail.booking-change-result',
            text: 'mail.text.booking-change-result',
            with: [
                'property' => MailContext::property(),
                'firstName' => MailContext::firstName($guestName),
                'bookingCode' => $code,
                'isApproved' => $isApproved,
                'isCancellation' => $req->type === 'cancellation',
                'priceDifference' => $priceDiff,
                'priceDifferenceFormatted' => MailDateFormatter::rupiah(abs($priceDiff)),
                'adminNotes' => trim((string) $req->admin_notes) ?: null,
                'payUrl' => $payUrl,
                'detailUrl' => $detailUrl,
                'preheader' => $isApproved
                    ? "Pengajuan untuk booking {$code} telah disetujui."
                    : "Pengajuan untuk booking {$code} belum dapat disetujui.",
            ],
        );
    }
}

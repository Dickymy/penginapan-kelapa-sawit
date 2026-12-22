<?php

namespace App\Mail;

use App\Mail\Concerns\TracksEmailDelivery;
use App\Models\BookingChangeRequest;
use App\Models\RoomType;
use App\Support\MailContext;
use App\Support\MailDateFormatter;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BookingChangeRequestMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels, TracksEmailDelivery;

    public function __construct(public BookingChangeRequest $changeRequest) {}

    public function envelope(): Envelope
    {
        $code = $this->changeRequest->booking?->booking_code ?? ('#' . $this->changeRequest->booking_id);
        $label = $this->changeRequest->type === 'cancellation' ? 'Pengajuan pembatalan' : 'Pengajuan perubahan';

        return $this->buildEnvelope("{$label} · {$code}");
    }

    public function content(): Content
    {
        $req = $this->changeRequest;
        $req->loadMissing(['booking', 'user']);

        $original = is_array($req->original_data) ? $req->original_data : [];
        $requested = is_array($req->requested_data) ? $req->requested_data : [];

        $roomTypeIds = array_values(array_filter([
            $original['room_type_id'] ?? null,
            $requested['room_type_id'] ?? null,
        ]));
        $roomTypes = empty($roomTypeIds)
            ? collect()
            : RoomType::whereIn('id', $roomTypeIds)->pluck('name', 'id');

        $typeLabel = match ($req->type) {
            'cancellation' => 'Pembatalan Booking',
            'reschedule' => 'Ubah Tanggal',
            'room_change' => 'Ubah Tipe Kamar',
            'guest_change' => 'Ubah Jumlah Tamu',
            default => ucfirst(str_replace('_', ' ', (string) $req->type)),
        };

        $formatBlock = function (array $data) use ($roomTypes): array {
            $rows = [];
            if (! empty($data['check_in'])) {
                $rows['Check-in'] = MailDateFormatter::fullDate(Carbon::parse($data['check_in']));
            }
            if (! empty($data['check_out'])) {
                $rows['Check-out'] = MailDateFormatter::fullDate(Carbon::parse($data['check_out']));
            }
            if (! empty($data['room_type_id'])) {
                $rows['Tipe Kamar'] = (string) ($roomTypes[$data['room_type_id']] ?? '-');
            }
            if (! empty($data['guest_count'])) {
                $rows['Jumlah Tamu'] = $data['guest_count'] . ' orang';
            }
            if (! empty($data['reason'])) {
                $rows['Alasan'] = (string) $data['reason'];
            }
            if (! empty($data['bank_name'])) {
                $rows['Rekening Refund'] = trim(($data['bank_name'] ?? '') . ' · ' . ($data['account_number'] ?? '') . ' a.n. ' . ($data['account_name'] ?? ''));
            }

            return $rows;
        };

        $guestName = $req->user?->name ?? $req->booking?->guest_name ?? '-';
        $code = $req->booking?->booking_code ?? '-';

        return new Content(
            view: 'mail.booking-change-request',
            text: 'mail.text.booking-change-request',
            with: [
                'property' => MailContext::property(),
                'bookingCode' => $code,
                'guestName' => $guestName,
                'typeLabel' => $typeLabel,
                'submittedAt' => MailDateFormatter::dateTimeWita($req->created_at ?? now()),
                'originalRows' => $formatBlock($original),
                'requestedRows' => $formatBlock($requested),
                'priceDifference' => (int) $req->price_difference,
                'priceDifferenceFormatted' => MailDateFormatter::rupiah(abs((int) $req->price_difference)),
                'adminUrl' => route('admin.booking-changes.show', $req),
                'preheader' => "{$guestName} mengajukan {$typeLabel} untuk {$code}.",
            ],
        );
    }
}

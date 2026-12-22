<?php

namespace App\Listeners;

use App\Models\Booking;
use App\Models\EmailLog;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Log;

class RecordEmailSentListener
{
    /**
     * Map EmailLog type to legacy timestamp column on bookings table.
     *
     * @var array<string, string>
     */
    private const BOOKING_TIMESTAMP_MAP = [
        'payment_reminder' => 'payment_reminder_email_sent_at',
        'payment_success' => 'payment_email_sent_at',
        'booking_cancelled' => 'cancellation_email_sent_at',
        'checkin_reminder' => 'reminder_email_sent_at',
        'post_checkout' => 'checkout_email_sent_at',
    ];

    public function handle(MessageSent $event): void
    {
        try {
            $header = $event->message->getHeaders()->get('X-Email-Log-Id');

            if (! $header) {
                return;
            }

            $emailLogId = (int) trim($header->getBodyAsString());
            if ($emailLogId <= 0) {
                return;
            }

            $log = EmailLog::find($emailLogId);
            if (! $log) {
                return;
            }

            $now = now();

            $log->update([
                'status' => EmailLog::STATUS_SENT,
                'attempts' => $log->attempts + 1,
                'sent_at' => $now,
                'failed_at' => null,
                'error' => null,
            ]);

            if ($log->booking_id && isset(self::BOOKING_TIMESTAMP_MAP[$log->type])) {
                $column = self::BOOKING_TIMESTAMP_MAP[$log->type];
                Booking::where('id', $log->booking_id)
                    ->whereNull($column)
                    ->update([$column => $now]);
            }
        } catch (\Throwable $e) {
            Log::warning('Gagal memperbarui status email_logs setelah MessageSent.', [
                'error' => $e->getMessage(),
            ]);
        }
    }
}

<?php

namespace App\Console\Commands;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Mail\PaymentReminderMail;
use App\Models\Booking;
use App\Models\Setting;
use App\Services\EmailDispatcher;
use Illuminate\Console\Command;

class SendPaymentRemindersCommand extends Command
{
    protected $signature = 'booking:send-payment-reminders';

    protected $description = 'Mengirim satu kali pengingat pembayaran untuk booking pending yang belum dibayar';

    public function handle(EmailDispatcher $emailDispatcher): int
    {
        if (! $emailDispatcher->isTypeEnabled('payment_reminder')) {
            $this->info('Pengingat pembayaran sedang dinonaktifkan di pengaturan.');

            return self::SUCCESS;
        }

        $delayMinutes = max(5, (int) Setting::get('email', 'payment_reminder_delay_minutes', 15));

        $bookings = Booking::where('status', BookingStatus::PendingPayment->value)
            ->where('payment_status', '!=', PaymentStatus::Paid->value)
            ->where('created_at', '<=', now()->subMinutes($delayMinutes))
            ->where('payment_expires_at', '>', now()->addMinutes(2))
            ->whereNotNull('guest_email')
            ->where('guest_email', '!=', '')
            ->whereNull('payment_reminder_email_sent_at')
            ->get();

        $queued = 0;
        foreach ($bookings as $booking) {
            $log = $emailDispatcher->sendOnce(
                type: 'payment_reminder',
                recipient: $booking->guest_email,
                mailable: new PaymentReminderMail($booking),
                dedupeKey: "payment_reminder:booking:{$booking->id}",
                booking: $booking,
            );

            if ($log !== null) {
                $queued++;
            }
        }

        $this->info("Berhasil menjadwalkan {$queued} email pengingat pembayaran.");

        return self::SUCCESS;
    }
}

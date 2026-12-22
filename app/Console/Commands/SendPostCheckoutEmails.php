<?php

namespace App\Console\Commands;

use App\Enums\BookingStatus;
use App\Mail\PostCheckoutMail;
use App\Models\Booking;
use App\Models\Setting;
use App\Services\EmailDispatcher;
use Illuminate\Console\Command;

class SendPostCheckoutEmails extends Command
{
    protected $signature = 'booking:send-post-checkout-emails {--scheduled : Patuhi jam pengiriman dari pengaturan admin}';

    protected $description = 'Mengirim email ucapan terima kasih dan ajakan ulasan untuk tamu yang check-out kemarin';

    public function handle(EmailDispatcher $emailDispatcher): int
    {
        if (! $emailDispatcher->isTypeEnabled('post_checkout')) {
            $this->info('Email pasca-checkout sedang dinonaktifkan di pengaturan.');

            return self::SUCCESS;
        }

        if ($this->option('scheduled')) {
            $targetTime = trim((string) Setting::get('email', 'post_checkout_time', '10:00')) ?: '10:00';
            $nowWita = now()->timezone('Asia/Makassar')->format('H:i');

            if ($nowWita < $targetTime) {
                return self::SUCCESS;
            }
        }

        $yesterday = now()->timezone('Asia/Makassar')->subDay()->toDateString();

        $bookings = Booking::whereIn('status', [
                BookingStatus::CheckedOut->value,
                BookingStatus::Completed->value,
            ])
            ->whereDate('check_out', $yesterday)
            ->whereNotNull('guest_email')
            ->where('guest_email', '!=', '')
            ->whereNull('checkout_email_sent_at')
            ->whereNull('email_unsubscribed_at')
            ->whereDoesntHave('review')
            ->get();

        $queued = 0;
        foreach ($bookings as $booking) {
            $log = $emailDispatcher->sendOnce(
                type: 'post_checkout',
                recipient: $booking->guest_email,
                mailable: new PostCheckoutMail($booking),
                dedupeKey: "post_checkout:booking:{$booking->id}",
                booking: $booking,
            );

            if ($log !== null) {
                $queued++;
            }
        }

        $this->info("Berhasil menjadwalkan {$queued} email pasca-checkout.");

        return self::SUCCESS;
    }
}

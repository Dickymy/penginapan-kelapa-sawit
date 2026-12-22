<?php

namespace App\Console\Commands;

use App\Enums\BookingStatus;
use App\Mail\CheckinReminderMail;
use App\Models\Booking;
use App\Models\Setting;
use App\Services\EmailDispatcher;
use Illuminate\Console\Command;

class SendCheckinReminders extends Command
{
    protected $signature = 'booking:send-checkin-reminders {--scheduled : Patuhi jam pengiriman dari pengaturan admin}';

    protected $description = 'Mengirim email pengingat check-in untuk tamu yang akan tiba besok';

    public function handle(EmailDispatcher $emailDispatcher): int
    {
        if (! $emailDispatcher->isTypeEnabled('checkin_reminder')) {
            $this->info('Pengingat check-in sedang dinonaktifkan di pengaturan.');

            return self::SUCCESS;
        }

        if ($this->option('scheduled')) {
            $targetTime = trim((string) Setting::get('email', 'checkin_reminder_time', '09:00')) ?: '09:00';
            $nowWita = now()->timezone('Asia/Makassar')->format('H:i');

            if ($nowWita < $targetTime) {
                return self::SUCCESS;
            }
        }

        $tomorrow = now()->timezone('Asia/Makassar')->addDay()->toDateString();

        $bookings = Booking::where('status', BookingStatus::Confirmed->value)
            ->whereDate('check_in', $tomorrow)
            ->whereNotNull('guest_email')
            ->where('guest_email', '!=', '')
            ->whereNull('reminder_email_sent_at')
            ->whereNull('email_unsubscribed_at')
            ->get();

        $queued = 0;
        foreach ($bookings as $booking) {
            // Skip if booking was created less than 2 days before check-in (guest just booked)
            $bookedDay = $booking->created_at?->copy()->timezone('Asia/Makassar')->startOfDay();
            $checkInDay = $booking->check_in?->copy()->startOfDay();

            if ($bookedDay && $checkInDay && $bookedDay->diffInDays($checkInDay, false) < 2) {
                continue;
            }

            $log = $emailDispatcher->sendOnce(
                type: 'checkin_reminder',
                recipient: $booking->guest_email,
                mailable: new CheckinReminderMail($booking),
                dedupeKey: "checkin_reminder:booking:{$booking->id}",
                booking: $booking,
            );

            if ($log !== null) {
                $queued++;
            }
        }

        $this->info("Berhasil menjadwalkan {$queued} email pengingat check-in.");

        return self::SUCCESS;
    }
}

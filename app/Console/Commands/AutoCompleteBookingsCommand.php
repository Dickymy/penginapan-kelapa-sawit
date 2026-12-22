<?php

namespace App\Console\Commands;

use App\Services\BookingService;
use Illuminate\Console\Command;

class AutoCompleteBookingsCommand extends Command
{
    protected $signature = 'booking:auto-complete {--dry-run : Hanya tampilkan jumlah booking yang memenuhi syarat tanpa mengubah data}';

    protected $description = 'Selesaikan otomatis booking yang masa menginapnya telah melewati batas waktu check-out + masa tenggang';

    public function handle(BookingService $bookingService): int
    {
        if (! config('booking.auto_complete_enabled', true)) {
            $this->info('Penyelesaian otomatis booking sedang dinonaktifkan melalui konfigurasi.');

            return self::SUCCESS;
        }

        $dryRun = (bool) $this->option('dry-run');
        $count = $bookingService->autoCompleteEndedBookings($dryRun);

        if ($dryRun) {
            $this->info("[Dry Run] Ditemukan {$count} booking yang memenuhi syarat untuk diselesaikan otomatis.");
        } else {
            $this->info("Berhasil menyelesaikan otomatis {$count} booking.");
        }

        return self::SUCCESS;
    }
}

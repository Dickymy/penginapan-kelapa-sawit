<?php

namespace App\Console\Commands;

use App\Mail\AdminReviewDigestMail;
use App\Models\Review;
use App\Models\Setting;
use App\Services\EmailDispatcher;
use App\Support\MailDateFormatter;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class SendAdminReviewDigestCommand extends Command
{
    protected $signature = 'admin:send-review-digest {--scheduled : Patuhi jam pengiriman dari pengaturan admin}';

    protected $description = 'Mengirim ringkasan harian ulasan tamu baru ke email notifikasi admin';

    public function handle(EmailDispatcher $emailDispatcher): int
    {
        if (! $emailDispatcher->isTypeEnabled('admin_review_digest')) {
            $this->info('Ringkasan ulasan harian admin sedang dinonaktifkan di pengaturan.');

            return self::SUCCESS;
        }

        $nowWita = now()->timezone('Asia/Makassar');

        if ($this->option('scheduled')) {
            $targetTime = trim((string) Setting::get('email', 'admin_review_digest_time', '18:00')) ?: '18:00';
            if ($nowWita->format('H:i') < $targetTime) {
                return self::SUCCESS;
            }
        }

        $reviews = Review::with('booking')
            ->where('created_at', '>=', now()->subDay())
            ->orderByDesc('created_at')
            ->get();

        if ($reviews->isEmpty()) {
            $this->info('Tidak ada ulasan baru dalam 24 jam terakhir.');

            return self::SUCCESS;
        }

        $payload = $reviews->map(function (Review $review): array {
            return [
                'guest_name' => $review->booking?->guest_name ?? 'Tamu',
                'booking_code' => $review->booking?->booking_code ?? '-',
                'room_type' => $review->booking?->room_type_name_snapshot ?? '-',
                'rating' => (int) $review->rating,
                'title' => $review->title,
                'comment' => Str::limit(trim((string) $review->comment), 220),
                'created_at_wita' => MailDateFormatter::dateTimeWita($review->created_at ?? now()),
            ];
        })->all();

        $avgRating = round((float) $reviews->avg('rating'), 1);
        $dateKey = $nowWita->toDateString();
        $dateLabel = MailDateFormatter::shortDate($nowWita);

        $logs = $emailDispatcher->sendToAdminsOnce(
            type: 'admin_review_digest',
            mailableFactory: fn () => new AdminReviewDigestMail($payload, $dateLabel, $avgRating),
            baseDedupeKey: "admin_review_digest:{$dateKey}",
            metadata: [
                'date' => $dateKey,
                'count' => count($payload),
            ],
        );

        $this->info('Berhasil menjadwalkan ringkasan ulasan ke ' . count($logs) . ' penerima admin.');

        return self::SUCCESS;
    }
}

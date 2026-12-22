<?php

namespace App\Console\Commands;

use App\Mail\TestEmailMail;
use App\Models\EmailLog;
use App\Services\EmailDispatcher;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class SendTestEmailCommand extends Command
{
    protected $signature = 'mail:test {email : Alamat email tujuan} {--queue : Kirim lewat antrean queue alih-alih langsung}';

    protected $description = 'Mengirim email percobaan untuk memverifikasi konfigurasi mailer';

    public function handle(EmailDispatcher $emailDispatcher): int
    {
        $email = strtolower(trim((string) $this->argument('email')));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error("Alamat email tidak valid: {$email}");

            return self::FAILURE;
        }

        if ($this->option('queue')) {
            $log = $emailDispatcher->sendOnce(
                type: 'test_email',
                recipient: $email,
                mailable: new TestEmailMail('CLI (queue)'),
                dedupeKey: 'test_email:' . Str::uuid(),
                respectToggle: false,
            );

            $this->info("Email percobaan dimasukkan ke antrean (EmailLog #{$log?->id}) ke {$email}.");

            return self::SUCCESS;
        }

        $mailable = new TestEmailMail('CLI (sync)');
        $log = EmailLog::create([
            'type' => 'test_email',
            'mailable_class' => TestEmailMail::class,
            'to_email' => $email,
            'subject' => $mailable->envelope()->subject,
            'dedupe_key' => 'test_email:' . Str::uuid(),
            'status' => EmailLog::STATUS_QUEUED,
            'queued_at' => now(),
        ]);

        $mailable->withEmailLogId($log->id);

        try {
            Mail::to($email)->sendNow($mailable);
            $this->info("Email percobaan berhasil dikirim ke {$email} menggunakan mailer '" . config('mail.default') . "' (EmailLog #{$log->id}).");

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $log->update([
                'status' => EmailLog::STATUS_FAILED,
                'failed_at' => now(),
                'error' => Str::limit($e->getMessage(), 1000),
            ]);

            $this->error('Gagal mengirim email percobaan: ' . $e->getMessage());

            return self::FAILURE;
        }
    }
}

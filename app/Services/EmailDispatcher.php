<?php

namespace App\Services;

use App\Mail\AdminLatePaymentAlertMail;
use App\Mail\BookingCancelledMail;
use App\Mail\BookingChangeRequestMail;
use App\Mail\BookingChangeResultMail;
use App\Mail\CheckinReminderMail;
use App\Mail\ContactAutoReplyMail;
use App\Mail\PaymentReminderMail;
use App\Mail\PaymentSuccessMail;
use App\Mail\PostCheckoutMail;
use App\Models\Booking;
use App\Models\BookingChangeRequest;
use App\Models\ContactMessage;
use App\Models\EmailLog;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class EmailDispatcher
{
    public const DEFAULT_ADMIN_EMAIL = 'penginapankelapasawit@gmail.com';

    /**
     * Non-essential email types that respect guest email_unsubscribed_at.
     */
    private const NON_ESSENTIAL_TYPES = [
        'checkin_reminder',
        'post_checkout',
    ];

    /**
     * Settings key + default toggle for optional email types.
     *
     * @var array<string, array{key: string, default: bool}>
     */
    private const TOGGLE_MAP = [
        'payment_reminder' => ['key' => 'payment_reminder_enabled', 'default' => true],
        'checkin_reminder' => ['key' => 'checkin_reminder_enabled', 'default' => true],
        'post_checkout' => ['key' => 'post_checkout_enabled', 'default' => true],
        'contact_auto_reply' => ['key' => 'contact_auto_reply_enabled', 'default' => false],
        'admin_review_digest' => ['key' => 'admin_review_digest_enabled', 'default' => true],
        'admin_late_payment' => ['key' => 'admin_late_payment_alert_enabled', 'default' => true],
    ];

    /**
     * Queue a Mailable exactly once for a given dedupe key.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function sendOnce(
        string $type,
        ?string $recipient,
        Mailable $mailable,
        string $dedupeKey,
        ?Booking $booking = null,
        ?User $user = null,
        array $metadata = [],
        bool $respectToggle = true,
    ): ?EmailLog {
        $email = strtolower(trim((string) $recipient));

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        if ($respectToggle && ! $this->isTypeEnabled($type)) {
            return null;
        }

        if ($booking && $booking->email_unsubscribed_at !== null && $this->isNonEssentialType($type)) {
            return null;
        }

        if ($this->isNonEssentialType($type)) {
            $owner = $user ?? $booking?->user;

            if ($owner) {
                if ($type === 'checkin_reminder' && $owner->email_reminders_enabled === false) {
                    return null;
                }
                if ($type === 'post_checkout' && $owner->email_review_requests_enabled === false) {
                    return null;
                }
            }
        }

        $subject = null;
        try {
            $subject = $mailable->envelope()->subject;
        } catch (\Throwable) {
            // Keep subject nullable if envelope resolution requires extra state
        }

        // Atomic deduplication via unique index on email_logs.dedupe_key
        try {
            $log = EmailLog::create([
                'type' => $type,
                'mailable_class' => $mailable::class,
                'booking_id' => $booking?->id,
                'user_id' => $user?->id ?? $booking?->user_id,
                'to_email' => $email,
                'subject' => $subject ? Str::limit($subject, 255, '') : null,
                'dedupe_key' => Str::limit($dedupeKey, 191, ''),
                'status' => EmailLog::STATUS_QUEUED,
                'attempts' => 0,
                'metadata' => empty($metadata) ? null : $metadata,
                'queued_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            return null;
        } catch (QueryException $e) {
            if ($this->isDuplicateKeyError($e)) {
                return null;
            }
            throw $e;
        }

        $this->dispatchMailable($log, $mailable);

        return $log;
    }

    /**
     * Send an admin notification to every configured admin recipient.
     *
     * @param  callable(string): Mailable  $mailableFactory
     * @param  array<string, mixed>  $metadata
     * @return array<int, EmailLog>
     */
    public function sendToAdminsOnce(
        string $type,
        callable $mailableFactory,
        string $baseDedupeKey,
        ?Booking $booking = null,
        array $metadata = [],
        bool $respectToggle = true,
    ): array {
        if ($respectToggle && ! $this->isTypeEnabled($type)) {
            return [];
        }

        $logs = [];
        foreach ($this->adminRecipients() as $adminEmail) {
            $dedupeKey = $baseDedupeKey . ':' . sha1($adminEmail);
            $log = $this->sendOnce(
                type: $type,
                recipient: $adminEmail,
                mailable: $mailableFactory($adminEmail),
                dedupeKey: $dedupeKey,
                booking: $booking,
                metadata: $metadata,
                respectToggle: false,
            );

            if ($log !== null) {
                $logs[] = $log;
            }
        }

        return $logs;
    }

    /**
     * Re-queue an existing EmailLog entry (used by admin "Kirim Ulang" action).
     */
    public function resend(EmailLog $log): EmailLog
    {
        if (! $log->canResend()) {
            throw new \RuntimeException('Jenis email ini tidak mendukung kirim ulang otomatis.');
        }

        $mailable = $this->rebuildMailable($log);

        $log->update([
            'status' => EmailLog::STATUS_QUEUED,
            'error' => null,
            'failed_at' => null,
            'queued_at' => now(),
        ]);

        $this->dispatchMailable($log, $mailable);

        return $log->fresh();
    }

    /**
     * Check if a given email type is currently enabled in admin settings.
     */
    public function isTypeEnabled(string $type): bool
    {
        if (! isset(self::TOGGLE_MAP[$type])) {
            return true;
        }

        $config = self::TOGGLE_MAP[$type];

        return (bool) Setting::get('email', $config['key'], $config['default']);
    }

    public function isNonEssentialType(string $type): bool
    {
        return in_array($type, self::NON_ESSENTIAL_TYPES, true);
    }

    /**
     * Resolve configured admin notification recipient email addresses.
     *
     * @return array<int, string>
     */
    public function adminRecipients(): array
    {
        $raw = trim((string) Setting::get('email', 'admin_recipients', ''));

        if ($raw === '') {
            $raw = trim((string) Setting::get('contact', 'email', ''));
        }

        if ($raw === '') {
            $raw = self::DEFAULT_ADMIN_EMAIL;
        }

        $parts = preg_split('/[\s,;]+/', $raw) ?: [];
        $valid = [];

        foreach ($parts as $part) {
            $email = strtolower(trim($part));
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $valid[$email] = $email;
            }
        }

        if (empty($valid)) {
            $fallback = strtolower(trim((string) config('mail.from.address', self::DEFAULT_ADMIN_EMAIL)));
            if (filter_var($fallback, FILTER_VALIDATE_EMAIL)) {
                $valid[$fallback] = $fallback;
            }
        }

        return array_values($valid);
    }

    public function replyToAddress(): ?string
    {
        $replyTo = trim((string) Setting::get('email', 'reply_to_email', self::DEFAULT_ADMIN_EMAIL));

        return filter_var($replyTo, FILTER_VALIDATE_EMAIL) ? $replyTo : null;
    }

    public function fromName(): string
    {
        $configured = trim((string) Setting::get('email', 'from_name', ''));

        return $configured !== '' ? $configured : (string) config('mail.from.name', 'Penginapan Kelapa Sawit');
    }

    /**
     * Attach tracking ID, target queue, and queue the mailable after any open DB transaction commits.
     */
    private function dispatchMailable(EmailLog $log, Mailable $mailable): void
    {
        if (method_exists($mailable, 'withEmailLogId')) {
            $mailable->withEmailLogId($log->id);
        }

        $queueName = (string) config('mail.queue', 'default');
        if ($queueName !== '' && method_exists($mailable, 'onQueue')) {
            $mailable->onQueue($queueName);
        }

        $send = function () use ($log, $mailable): void {
            try {
                Mail::to($log->to_email)->queue($mailable);
            } catch (\Throwable $e) {
                Log::error('Gagal memasukkan email ke antrean.', [
                    'email_log_id' => $log->id,
                    'type' => $log->type,
                    'to' => $log->to_email,
                    'error' => $e->getMessage(),
                ]);

                $log->update([
                    'status' => EmailLog::STATUS_FAILED,
                    'failed_at' => now(),
                    'error' => Str::limit($e->getMessage(), 1000),
                ]);
            }
        };

        if (DB::transactionLevel() > 0) {
            DB::afterCommit($send);
        } else {
            $send();
        }
    }

    private function rebuildMailable(EmailLog $log): Mailable
    {
        $booking = $log->booking_id ? Booking::find($log->booking_id) : null;
        $meta = $log->metadata ?? [];

        return match ($log->type) {
            'payment_reminder' => $booking
                ? new PaymentReminderMail($booking)
                : throw new \RuntimeException('Data booking tidak ditemukan.'),
            'payment_success' => $booking
                ? new PaymentSuccessMail($booking)
                : throw new \RuntimeException('Data booking tidak ditemukan.'),
            'booking_cancelled' => $booking
                ? new BookingCancelledMail($booking)
                : throw new \RuntimeException('Data booking tidak ditemukan.'),
            'checkin_reminder' => $booking
                ? new CheckinReminderMail($booking)
                : throw new \RuntimeException('Data booking tidak ditemukan.'),
            'post_checkout' => $booking
                ? new PostCheckoutMail($booking)
                : throw new \RuntimeException('Data booking tidak ditemukan.'),
            'booking_change_request' => ($cr = BookingChangeRequest::with(['booking', 'user'])->find($meta['change_request_id'] ?? 0))
                ? new BookingChangeRequestMail($cr)
                : throw new \RuntimeException('Data pengajuan perubahan tidak ditemukan.'),
            'booking_change_result' => ($cr = BookingChangeRequest::with(['booking', 'user'])->find($meta['change_request_id'] ?? 0))
                ? new BookingChangeResultMail($cr)
                : throw new \RuntimeException('Data pengajuan perubahan tidak ditemukan.'),
            'contact_auto_reply' => ($msg = ContactMessage::find($meta['contact_message_id'] ?? 0))
                ? new ContactAutoReplyMail($msg)
                : throw new \RuntimeException('Data pesan kontak tidak ditemukan.'),
            'admin_late_payment' => ($booking && ($payment = Payment::find($meta['payment_id'] ?? 0)))
                ? new AdminLatePaymentAlertMail($booking, $payment, (string) ($meta['reason'] ?? $booking->attention_reason ?? 'late_payment'))
                : throw new \RuntimeException('Data booking atau pembayaran tidak ditemukan.'),
            default => throw new \RuntimeException('Jenis email tidak mendukung kirim ulang.'),
        };
    }

    private function isDuplicateKeyError(QueryException $e): bool
    {
        $sqlState = (string) ($e->errorInfo[0] ?? '');
        $driverCode = (int) ($e->errorInfo[1] ?? 0);

        // MySQL 1062 / SQLSTATE 23000 / SQLite 19 (UNIQUE constraint failed)
        return $sqlState === '23000' || $driverCode === 1062 || $driverCode === 19;
    }
}

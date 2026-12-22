<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailLog extends Model
{
    use HasFactory;

    public const STATUS_QUEUED = 'queued';
    public const STATUS_SENT = 'sent';
    public const STATUS_FAILED = 'failed';
    public const STATUS_SKIPPED = 'skipped';

    public const TYPE_LABELS = [
        'payment_reminder' => 'Pengingat Pembayaran',
        'payment_success' => 'Pembayaran Diterima',
        'booking_cancelled' => 'Booking Dibatalkan',
        'checkin_reminder' => 'Pengingat Check-in H-1',
        'post_checkout' => 'Ucapan & Ulasan Pasca-Checkout',
        'booking_change_request' => 'Pengajuan Perubahan (Admin)',
        'booking_change_result' => 'Hasil Pengajuan Perubahan',
        'contact_auto_reply' => 'Balasan Otomatis Kontak',
        'admin_review_digest' => 'Ringkasan Ulasan Harian (Admin)',
        'admin_late_payment' => 'Peringatan Bayar Terlambat (Admin)',
        'admin_new_login' => 'Peringatan Login Admin Baru',
        'test_email' => 'Uji Kirim Email',
    ];

    public const STATUS_LABELS = [
        self::STATUS_QUEUED => 'Antre',
        self::STATUS_SENT => 'Terkirim',
        self::STATUS_FAILED => 'Gagal',
        self::STATUS_SKIPPED => 'Dilewati',
    ];

    protected $fillable = [
        'type',
        'mailable_class',
        'booking_id',
        'user_id',
        'to_email',
        'subject',
        'dedupe_key',
        'status',
        'attempts',
        'error',
        'metadata',
        'queued_at',
        'sent_at',
        'failed_at',
    ];

    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'metadata' => 'array',
            'queued_at' => 'datetime',
            'sent_at' => 'datetime',
            'failed_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPE_LABELS[$this->type] ?? ucfirst(str_replace('_', ' ', $this->type));
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst($this->status);
    }

    public function canResend(): bool
    {
        return in_array($this->type, [
            'payment_reminder',
            'payment_success',
            'booking_cancelled',
            'checkin_reminder',
            'post_checkout',
            'booking_change_request',
            'booking_change_result',
            'contact_auto_reply',
            'admin_late_payment',
        ], true);
    }
}

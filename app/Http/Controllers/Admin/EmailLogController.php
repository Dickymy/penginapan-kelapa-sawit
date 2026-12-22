<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SendTestEmailRequest;
use App\Mail\AdminLatePaymentAlertMail;
use App\Mail\AdminNewLoginAlertMail;
use App\Mail\AdminReviewDigestMail;
use App\Mail\BookingCancelledMail;
use App\Mail\BookingChangeRequestMail;
use App\Mail\BookingChangeResultMail;
use App\Mail\CheckinReminderMail;
use App\Mail\ContactAutoReplyMail;
use App\Mail\PaymentReminderMail;
use App\Mail\PaymentSuccessMail;
use App\Mail\PostCheckoutMail;
use App\Mail\TestEmailMail;
use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingChangeRequest;
use App\Models\ContactMessage;
use App\Models\EmailLog;
use App\Models\Payment;
use App\Models\User;
use App\Services\EmailDispatcher;
use App\Support\MailDateFormatter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;

class EmailLogController extends Controller
{
    public const PREVIEW_TYPES = [
        'payment_success' => 'Pembayaran Diterima',
        'payment_reminder' => 'Pengingat Bayar',
        'checkin_reminder' => 'Pengingat Check-in',
        'post_checkout' => 'Ajakan Ulasan',
        'booking_cancelled' => 'Booking Dibatalkan',
        'booking_change_request' => 'Pengajuan Perubahan (Admin)',
        'booking_change_result' => 'Hasil Perubahan',
        'admin_review_digest' => 'Digest Ulasan (Admin)',
        'admin_late_payment' => 'Bayar Terlambat (Admin)',
        'admin_new_login' => 'Login IP Baru (Admin)',
        'contact_auto_reply' => 'Auto-Reply Kontak',
    ];

    public function __construct(
        private EmailDispatcher $emailDispatcher,
    ) {}

    public function index(Request $request): View
    {
        $query = EmailLog::with('booking')->latest();

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        if ($request->filled('type')) {
            $query->where('type', (string) $request->input('type'));
        }

        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $query->where(function ($q) use ($term) {
                $q->where('to_email', 'like', "%{$term}%")
                    ->orWhere('subject', 'like', "%{$term}%")
                    ->orWhereHas('booking', fn ($bq) => $bq->where('booking_code', 'like', "%{$term}%"));
            });
        }

        $logs = $query->paginate(20)->withQueryString();

        $counts = [
            'sent' => EmailLog::where('status', EmailLog::STATUS_SENT)->count(),
            'queued' => EmailLog::where('status', EmailLog::STATUS_QUEUED)->count(),
            'failed' => EmailLog::where('status', EmailLog::STATUS_FAILED)->count(),
        ];

        $typeLabels = EmailLog::TYPE_LABELS;
        $statusLabels = EmailLog::STATUS_LABELS;
        $previewTypes = self::PREVIEW_TYPES;
        $defaultTestEmail = Auth::guard('admin')->user()?->email ?? EmailDispatcher::DEFAULT_ADMIN_EMAIL;

        return view('admin.email-logs.index', compact(
            'logs',
            'counts',
            'typeLabels',
            'statusLabels',
            'previewTypes',
            'defaultTestEmail',
        ));
    }

    public function resend(EmailLog $emailLog): RedirectResponse
    {
        try {
            $this->emailDispatcher->resend($emailLog);

            AuditLog::record(
                action: 'email_log_resent',
                actorType: 'admin',
                actorId: Auth::guard('admin')->id(),
                subjectType: 'email_log',
                subjectId: $emailLog->id,
                metadata: [
                    'type' => $emailLog->type,
                    'to_email' => $emailLog->to_email,
                ],
            );

            return back()->with('success', "Email ke {$emailLog->to_email} berhasil dijadwalkan untuk dikirim ulang.");
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal mengirim ulang email: ' . $e->getMessage());
        }
    }

    public function sendTest(SendTestEmailRequest $request): RedirectResponse
    {
        $recipient = strtolower(trim((string) $request->validated('email')));
        $admin = Auth::guard('admin')->user();
        $mailable = new TestEmailMail('Panel Admin (' . ($admin?->name ?? 'Admin') . ')');

        $log = EmailLog::create([
            'type' => 'test_email',
            'mailable_class' => TestEmailMail::class,
            'to_email' => $recipient,
            'subject' => $mailable->envelope()->subject,
            'dedupe_key' => 'test_email:' . Str::uuid(),
            'status' => EmailLog::STATUS_QUEUED,
            'queued_at' => now(),
        ]);

        $mailable->withEmailLogId($log->id);

        try {
            Mail::to($recipient)->sendNow($mailable);

            return back()->with('success', "Email uji coba berhasil dikirim ke {$recipient}.");
        } catch (\Throwable $e) {
            $log->update([
                'status' => EmailLog::STATUS_FAILED,
                'failed_at' => now(),
                'error' => Str::limit($e->getMessage(), 1000),
            ]);

            return back()->with('error', 'Gagal mengirim email uji coba: ' . $e->getMessage());
        }
    }

    public function preview(string $type): Response
    {
        if (! array_key_exists($type, self::PREVIEW_TYPES)) {
            abort(404);
        }

        $mailable = $this->makePreviewMailable($type);

        return response($mailable->render(), 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    private function makePreviewMailable(string $type): \Illuminate\Mail\Mailable
    {
        $booking = Booking::latest()->first() ?? $this->sampleBooking();

        return match ($type) {
            'payment_reminder' => new PaymentReminderMail($booking),
            'payment_success' => new PaymentSuccessMail($booking),
            'booking_cancelled' => new BookingCancelledMail($booking),
            'checkin_reminder' => new CheckinReminderMail($booking),
            'post_checkout' => new PostCheckoutMail($booking),
            'booking_change_request' => new BookingChangeRequestMail(
                BookingChangeRequest::with(['booking', 'user'])->latest()->first() ?? $this->sampleChangeRequest($booking)
            ),
            'booking_change_result' => new BookingChangeResultMail(
                BookingChangeRequest::with(['booking', 'user'])->latest()->first() ?? $this->sampleChangeRequest($booking, 'approved')
            ),
            'admin_review_digest' => new AdminReviewDigestMail(
                reviews: [
                    [
                        'guest_name' => 'Dicky Pratama',
                        'booking_code' => $booking->booking_code,
                        'room_type' => $booking->room_type_name_snapshot ?: 'Kamar Deluxe',
                        'rating' => 5,
                        'title' => 'Kamar bersih dan tenang',
                        'comment' => 'AC dingin, air lancar, resepsionis ramah sekali. Cocok untuk istirahat setelah perjalanan jauh.',
                        'created_at_wita' => MailDateFormatter::dateTimeWita(now()->subHours(2)),
                    ],
                ],
                dateLabel: MailDateFormatter::shortDate(now()),
                averageRating: 5.0,
            ),
            'admin_late_payment' => new AdminLatePaymentAlertMail(
                booking: $booking,
                payment: Payment::latest()->first() ?? new Payment([
                    'amount' => $booking->total_amount ?: 250000,
                    'paid_at' => now(),
                ]),
                reason: 'late_payment_after_booking_expired',
            ),
            'admin_new_login' => new AdminNewLoginAlertMail(
                admin: Auth::guard('admin')->user() ?? new Admin(['name' => 'Admin']),
                ipAddress: '114.10.24.88',
                userAgent: 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) Safari/604.1',
                loginTimeWita: MailDateFormatter::dateTimeWita(now()),
            ),
            'contact_auto_reply' => new ContactAutoReplyMail(
                ContactMessage::latest()->first() ?? new ContactMessage([
                    'name' => 'Budi Santoso',
                    'email' => 'budi@example.com',
                    'subject' => 'Tanya ketersediaan kamar akhir pekan',
                    'message' => 'Halo, apakah kamar Deluxe tersedia untuk Sabtu besok untuk 2 orang?',
                ])
            ),
            default => abort(404),
        };
    }

    private function sampleBooking(): Booking
    {
        $booking = new Booking([
            'booking_code' => 'BKG-202612-0012',
            'guest_name' => 'Dicky Pratama',
            'guest_email' => 'tamu@example.com',
            'guest_whatsapp' => '6281234567890',
            'room_type_name_snapshot' => 'Kamar Deluxe',
            'room_name_snapshot' => 'Deluxe 102',
            'check_in' => today()->addDays(2),
            'check_out' => today()->addDays(4),
            'nights' => 2,
            'guest_count' => 2,
            'subtotal' => 400000,
            'total_amount' => 400000,
            'status' => BookingStatus::Confirmed,
            'payment_status' => PaymentStatus::Paid,
            'payment_expires_at' => now()->addMinutes(14),
        ]);
        $booking->id = 1;

        return $booking;
    }

    private function sampleChangeRequest(Booking $booking, string $status = 'pending'): BookingChangeRequest
    {
        $req = new BookingChangeRequest([
            'booking_id' => $booking->id,
            'type' => 'reschedule',
            'status' => $status,
            'original_data' => [
                'check_in' => today()->addDays(2)->toDateString(),
                'check_out' => today()->addDays(4)->toDateString(),
                'guest_count' => 2,
            ],
            'requested_data' => [
                'check_in' => today()->addDays(3)->toDateString(),
                'check_out' => today()->addDays(5)->toDateString(),
                'guest_count' => 2,
            ],
            'price_difference' => 0,
            'admin_notes' => $status === 'rejected' ? 'Kamar sudah penuh di tanggal baru.' : null,
        ]);
        $req->id = 1;
        $req->created_at = now();
        $req->setRelation('booking', $booking);
        $req->setRelation('user', new User(['name' => $booking->guest_name ?: 'Dicky Pratama']));

        return $req;
    }
}

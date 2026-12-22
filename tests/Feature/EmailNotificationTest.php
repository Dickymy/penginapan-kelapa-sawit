<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Events\BookingCancelled;
use App\Events\BookingCreated;
use App\Events\PaymentConfirmed;
use App\Listeners\SendBookingCancelledListener;
use App\Listeners\SendBookingConfirmationListener;
use App\Listeners\SendPaymentSuccessListener;
use App\Mail\AdminLatePaymentAlertMail;
use App\Mail\AdminReviewDigestMail;
use App\Mail\BookingCancelledMail;
use App\Mail\BookingChangeRequestMail;
use App\Mail\BookingChangeResultMail;
use App\Mail\BookingConfirmationMail;
use App\Mail\CheckinReminderMail;
use App\Mail\PaymentReminderMail;
use App\Mail\PaymentSuccessMail;
use App\Mail\PostCheckoutMail;
use App\Mail\TestEmailMail;
use App\Models\Admin;
use App\Models\Booking;
use App\Models\BookingChangeRequest;
use App\Models\EmailLog;
use App\Models\Payment;
use App\Models\Review;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Setting;
use App\Models\User;
use App\Services\BookingService;
use App\Services\EmailDispatcher;
use App\Services\MidtransPaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): Admin
    {
        return Admin::create([
            'name' => 'Admin Utama',
            'email' => 'admin@example.com',
            'password' => bcrypt('Password123!'),
            'role' => 'super_admin',
            'is_active' => true,
        ]);
    }

    public function test_booking_service_dispatches_booking_created_event(): void
    {
        Event::fake([BookingCreated::class]);

        $roomType = RoomType::factory()->create();
        Room::factory()->create(['room_type_id' => $roomType->id]);

        $service = app(BookingService::class);
        $service->createGuestBooking([
            'room_type_id' => $roomType->id,
            'check_in' => today()->addDays(2)->toDateString(),
            'check_out' => today()->addDays(4)->toDateString(),
            'guest_name' => 'John Doe',
            'guest_email' => 'john@example.com',
            'guest_whatsapp' => '081234567890',
        ]);

        Event::assertDispatched(BookingCreated::class);
    }

    public function test_pending_booking_does_not_send_immediate_confirmation_email(): void
    {
        Mail::fake();

        $booking = Booking::factory()->create([
            'status' => BookingStatus::PendingPayment,
            'guest_email' => 'john@example.com',
        ]);

        $listener = new SendBookingConfirmationListener();
        $listener->handle(new BookingCreated($booking));

        Mail::assertNotQueued(BookingConfirmationMail::class);
        Mail::assertNothingQueued();
        $this->assertDatabaseCount('email_logs', 0);
    }

    public function test_payment_reminder_sent_once_after_delay_for_unpaid_booking(): void
    {
        Mail::fake();

        // Eligible: created 20 minutes ago, still 10 minutes left
        $eligible = Booking::factory()->create([
            'status' => BookingStatus::PendingPayment,
            'payment_status' => PaymentStatus::Unpaid,
            'guest_email' => 'tamu1@example.com',
            'created_at' => now()->subMinutes(20),
            'payment_expires_at' => now()->addMinutes(10),
        ]);

        // Too new: created 5 minutes ago
        Booking::factory()->create([
            'status' => BookingStatus::PendingPayment,
            'payment_status' => PaymentStatus::Unpaid,
            'guest_email' => 'tamu2@example.com',
            'created_at' => now()->subMinutes(5),
            'payment_expires_at' => now()->addMinutes(25),
        ]);

        // Already confirmed
        Booking::factory()->create([
            'status' => BookingStatus::Confirmed,
            'payment_status' => PaymentStatus::Paid,
            'guest_email' => 'tamu3@example.com',
            'created_at' => now()->subMinutes(20),
            'payment_expires_at' => now()->addMinutes(10),
        ]);

        $this->artisan('booking:send-payment-reminders')->assertExitCode(0);
        // Second run must not duplicate thanks to unique dedupe_key
        $this->artisan('booking:send-payment-reminders')->assertExitCode(0);

        Mail::assertQueued(PaymentReminderMail::class, 1);
        Mail::assertQueued(PaymentReminderMail::class, fn ($mail) => $mail->hasTo('tamu1@example.com') && $mail->booking->id === $eligible->id);
        $this->assertDatabaseHas('email_logs', [
            'type' => 'payment_reminder',
            'booking_id' => $eligible->id,
            'to_email' => 'tamu1@example.com',
            'status' => EmailLog::STATUS_QUEUED,
        ]);
    }

    public function test_payment_reminder_skipped_when_disabled_in_settings(): void
    {
        Mail::fake();
        Setting::set('email', 'payment_reminder_enabled', false, null, 'boolean');

        Booking::factory()->create([
            'status' => BookingStatus::PendingPayment,
            'payment_status' => PaymentStatus::Unpaid,
            'guest_email' => 'tamu@example.com',
            'created_at' => now()->subMinutes(20),
            'payment_expires_at' => now()->addMinutes(10),
        ]);

        $this->artisan('booking:send-payment-reminders')->assertExitCode(0);
        Mail::assertNothingQueued();
    }

    public function test_payment_success_queues_once_and_honest_sent_status_updates_on_message_sent(): void
    {
        // Use real array mailer (not Mail::fake) so MessageSent fires and updates email_logs honestly
        config(['mail.default' => 'array', 'queue.default' => 'sync']);

        $booking = Booking::factory()->create([
            'status' => BookingStatus::Confirmed,
            'payment_status' => PaymentStatus::Paid,
            'guest_email' => 'dicky@example.com',
            'payment_email_sent_at' => null,
        ]);
        $payment = Payment::factory()->create(['booking_id' => $booking->id]);

        $listener = app(SendPaymentSuccessListener::class);
        $listener->handle(new PaymentConfirmed($booking, $payment));
        // Duplicate event must be ignored atomically
        $listener->handle(new PaymentConfirmed($booking, $payment));

        $this->assertDatabaseCount('email_logs', 1);
        $this->assertDatabaseHas('email_logs', [
            'type' => 'payment_success',
            'booking_id' => $booking->id,
            'to_email' => 'dicky@example.com',
            'status' => EmailLog::STATUS_SENT,
            'attempts' => 1,
        ]);
        $this->assertNotNull($booking->fresh()->payment_email_sent_at);
    }

    public function test_expired_unpaid_booking_does_not_send_cancellation_email(): void
    {
        Mail::fake();

        $booking = Booking::factory()->create([
            'status' => BookingStatus::PendingPayment,
            'payment_status' => PaymentStatus::Unpaid,
            'guest_email' => 'expired@example.com',
            'payment_expires_at' => now()->subMinutes(5),
        ]);

        $expired = app(BookingService::class)->expirePendingBooking($booking);

        $this->assertTrue($expired);
        $this->assertSame(BookingStatus::Expired, $booking->fresh()->status);
        Mail::assertNotQueued(BookingCancelledMail::class);
        $this->assertDatabaseCount('email_logs', 0);

        // Even if BookingCancelled event is dispatched manually for an Expired booking, listener skips it
        app(SendBookingCancelledListener::class)->handle(new BookingCancelled($booking->fresh()));
        Mail::assertNothingQueued();
    }

    public function test_booking_cancelled_sends_email_only_once(): void
    {
        Mail::fake();

        $booking = Booking::factory()->create([
            'status' => BookingStatus::Cancelled,
            'guest_email' => 'john@example.com',
            'cancellation_email_sent_at' => null,
        ]);

        $listener = app(SendBookingCancelledListener::class);
        $listener->handle(new BookingCancelled($booking));
        $listener->handle(new BookingCancelled($booking));

        Mail::assertQueued(BookingCancelledMail::class, 1);
        $this->assertDatabaseCount('email_logs', 1);
    }

    public function test_send_checkin_reminders_skips_last_minute_and_unsubscribed_bookings(): void
    {
        Mail::fake();

        $tomorrow = now()->timezone('Asia/Makassar')->addDay()->toDateString();

        // Eligible: booked 5 days ago for tomorrow
        $eligible = Booking::factory()->create([
            'status' => BookingStatus::Confirmed,
            'check_in' => $tomorrow,
            'guest_email' => 'eligible@example.com',
            'created_at' => now()->subDays(5),
            'reminder_email_sent_at' => null,
        ]);

        // Skipped: booked today for tomorrow (< 2 days before check-in)
        Booking::factory()->create([
            'status' => BookingStatus::Confirmed,
            'check_in' => $tomorrow,
            'guest_email' => 'lastminute@example.com',
            'created_at' => now(),
            'reminder_email_sent_at' => null,
        ]);

        // Skipped: unsubscribed from reminders
        Booking::factory()->create([
            'status' => BookingStatus::Confirmed,
            'check_in' => $tomorrow,
            'guest_email' => 'unsub@example.com',
            'created_at' => now()->subDays(4),
            'email_unsubscribed_at' => now()->subDay(),
        ]);

        // Skipped: check-in today
        Booking::factory()->create([
            'status' => BookingStatus::Confirmed,
            'check_in' => now()->timezone('Asia/Makassar')->toDateString(),
            'guest_email' => 'today@example.com',
            'created_at' => now()->subDays(4),
        ]);

        $this->artisan('booking:send-checkin-reminders')->assertExitCode(0);

        Mail::assertQueued(CheckinReminderMail::class, 1);
        Mail::assertQueued(CheckinReminderMail::class, fn ($mail) => $mail->hasTo('eligible@example.com') && $mail->booking->id === $eligible->id);
    }

    public function test_send_post_checkout_emails_skips_already_reviewed_bookings(): void
    {
        Mail::fake();

        $yesterday = now()->timezone('Asia/Makassar')->subDay()->toDateString();
        $user = User::factory()->create();

        // Eligible: checked out yesterday, no review yet
        $eligible = Booking::factory()->create([
            'user_id' => $user->id,
            'status' => BookingStatus::CheckedOut,
            'check_out' => $yesterday,
            'guest_email' => 'jane1@example.com',
            'checkout_email_sent_at' => null,
        ]);

        // Skipped: already left a review
        $alreadyReviewed = Booking::factory()->create([
            'user_id' => $user->id,
            'status' => BookingStatus::Completed,
            'check_out' => $yesterday,
            'guest_email' => 'jane2@example.com',
            'checkout_email_sent_at' => null,
        ]);
        Review::create([
            'user_id' => $user->id,
            'booking_id' => $alreadyReviewed->id,
            'rating' => 5,
            'title' => 'Nyaman',
            'comment' => 'Kamar sangat bersih.',
            'is_published' => true,
        ]);

        // Skipped: checked out today
        Booking::factory()->create([
            'status' => BookingStatus::CheckedOut,
            'check_out' => now()->timezone('Asia/Makassar')->toDateString(),
            'guest_email' => 'jane3@example.com',
        ]);

        $this->artisan('booking:send-post-checkout-emails')->assertExitCode(0);

        Mail::assertQueued(PostCheckoutMail::class, 1);
        Mail::assertQueued(PostCheckoutMail::class, fn ($mail) => $mail->hasTo('jane1@example.com') && $mail->booking->id === $eligible->id);
    }

    public function test_admin_review_digest_combines_new_reviews_into_one_email(): void
    {
        Mail::fake();
        Setting::set('email', 'admin_recipients', 'owner@example.com');

        $user = User::factory()->create();
        $booking1 = Booking::factory()->create(['user_id' => $user->id, 'guest_name' => 'Andi']);
        $booking2 = Booking::factory()->create(['user_id' => $user->id, 'guest_name' => 'Budi']);

        Review::create([
            'user_id' => $user->id,
            'booking_id' => $booking1->id,
            'rating' => 5,
            'comment' => 'Sangat bersih dan ramah.',
            'is_published' => false,
        ]);
        Review::create([
            'user_id' => $user->id,
            'booking_id' => $booking2->id,
            'rating' => 4,
            'comment' => 'Lokasi strategis.',
            'is_published' => false,
        ]);

        $this->artisan('admin:send-review-digest')->assertExitCode(0);
        // Duplicate run same day must not send twice
        $this->artisan('admin:send-review-digest')->assertExitCode(0);

        Mail::assertQueued(AdminReviewDigestMail::class, 1);
        Mail::assertQueued(AdminReviewDigestMail::class, function (AdminReviewDigestMail $mail) {
            return $mail->hasTo('owner@example.com') && count($mail->reviews) === 2;
        });
    }

    public function test_guest_without_email_is_skipped_safely(): void
    {
        Mail::fake();

        $booking = Booking::factory()->create([
            'status' => BookingStatus::Confirmed,
            'guest_email' => null,
        ]);
        $payment = Payment::factory()->create(['booking_id' => $booking->id]);

        app(SendPaymentSuccessListener::class)->handle(new PaymentConfirmed($booking, $payment));

        Mail::assertNothingQueued();
        $this->assertDatabaseCount('email_logs', 0);
    }

    public function test_failed_mailable_marks_email_log_as_failed(): void
    {
        $booking = Booking::factory()->create(['guest_email' => 'fail@example.com']);
        $log = EmailLog::create([
            'type' => 'payment_success',
            'mailable_class' => PaymentSuccessMail::class,
            'booking_id' => $booking->id,
            'to_email' => 'fail@example.com',
            'dedupe_key' => 'payment_success:booking:' . $booking->id,
            'status' => EmailLog::STATUS_QUEUED,
            'queued_at' => now(),
        ]);

        $mailable = (new PaymentSuccessMail($booking))->withEmailLogId($log->id);
        $mailable->failed(new \RuntimeException('SMTP connection refused'));

        $this->assertDatabaseHas('email_logs', [
            'id' => $log->id,
            'status' => EmailLog::STATUS_FAILED,
            'error' => 'SMTP connection refused',
        ]);
    }

    public function test_signed_unsubscribe_marks_booking_and_supports_one_click_post(): void
    {
        $booking = Booking::factory()->create(['email_unsubscribed_at' => null]);
        $url = URL::temporarySignedRoute('email.unsubscribe', now()->addDays(10), [
            'bookingCode' => $booking->booking_code,
        ]);

        $this->get($url)->assertOk()->assertSee('Pengingat Email Dihentikan');
        $this->assertNotNull($booking->fresh()->email_unsubscribed_at);

        $this->post($url)->assertOk();
    }

    public function test_admin_email_logs_authorization_resend_preview_and_settings(): void
    {
        Mail::fake();

        // Guest/unauthenticated cannot access admin email logs or settings
        $this->get(route('admin.email-logs.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.settings.edit', 'email'))->assertRedirect(route('admin.login'));

        $admin = $this->createAdmin();
        $booking = Booking::factory()->create(['guest_email' => 'resend@example.com']);

        $log = EmailLog::create([
            'type' => 'payment_success',
            'mailable_class' => PaymentSuccessMail::class,
            'booking_id' => $booking->id,
            'to_email' => 'resend@example.com',
            'subject' => 'Pembayaran diterima',
            'dedupe_key' => 'payment_success:booking:' . $booking->id,
            'status' => EmailLog::STATUS_FAILED,
            'error' => 'Timeout',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.email-logs.index'))
            ->assertOk()
            ->assertSee('resend@example.com');

        // Resend failed email
        $this->actingAs($admin, 'admin')
            ->post(route('admin.email-logs.resend', $log))
            ->assertRedirect();

        Mail::assertQueued(PaymentSuccessMail::class, 1);
        $this->assertSame(EmailLog::STATUS_QUEUED, $log->fresh()->status);

        // Preview templates render cleanly with HTTP 200
        foreach (array_keys(\App\Http\Controllers\Admin\EmailLogController::PREVIEW_TYPES) as $previewType) {
            $this->actingAs($admin, 'admin')
                ->get(route('admin.email-logs.preview', $previewType))
                ->assertOk();
        }

        // Update email settings
        $this->actingAs($admin, 'admin')
            ->put(route('admin.settings.update', 'email'), [
                'from_name' => 'Penginapan Kelapa Sawit',
                'reply_to_email' => 'penginapankelapasawit@gmail.com',
                'admin_recipients' => 'penginapankelapasawit@gmail.com, owner@example.com',
                'payment_reminder_enabled' => '1',
                'payment_reminder_delay_minutes' => 15,
                'checkin_reminder_enabled' => '1',
                'checkin_reminder_time' => '08:30',
                'post_checkout_enabled' => '1',
                'post_checkout_time' => '10:00',
                'admin_review_digest_enabled' => '1',
                'admin_review_digest_time' => '18:00',
                'admin_late_payment_alert_enabled' => '1',
                'contact_auto_reply_enabled' => '0',
            ])
            ->assertRedirect();

        $this->assertSame(
            ['penginapankelapasawit@gmail.com', 'owner@example.com'],
            app(EmailDispatcher::class)->adminRecipients()
        );

        // Invalid admin recipient fails validation
        $this->actingAs($admin, 'admin')
            ->put(route('admin.settings.update', 'email'), [
                'admin_recipients' => 'bukan-email-valid',
            ])
            ->assertSessionHasErrors('admin_recipients');
    }

    public function test_mail_test_cli_command_works(): void
    {
        config(['mail.default' => 'array']);

        $this->artisan('mail:test', ['email' => 'uji@example.com'])
            ->assertExitCode(0);

        $this->assertDatabaseHas('email_logs', [
            'type' => 'test_email',
            'to_email' => 'uji@example.com',
            'status' => EmailLog::STATUS_SENT,
        ]);
    }
}

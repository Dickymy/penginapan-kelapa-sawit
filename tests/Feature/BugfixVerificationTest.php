<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\PromotionType;
use App\Enums\PromotionUsageStatus;
use App\Models\Admin;
use App\Models\Booking;
use App\Models\LoyaltyTransaction;
use App\Models\Payment;
use App\Models\Promotion;
use App\Models\PromotionUsage;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use App\Services\BookingService;
use App\Services\InvoiceService;
use App\Services\MidtransPaymentService;
use App\Services\PricingService;
use App\Support\Phone\PhoneNormalizer;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class BugfixVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(array $overrides = []): Admin
    {
        return Admin::create(array_merge([
            'name' => 'Admin Test',
            'email' => 'admin-bugfix@example.com',
            'password' => bcrypt('AdminStrong!123'),
            'role' => 'super_admin',
            'is_active' => true,
        ], $overrides));
    }

    public function test_member_cannot_calculate_change_or_cancel_another_members_booking(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $attacker = User::factory()->create(['email_verified_at' => now()]);

        $roomType = RoomType::factory()->create(['base_price' => 250000]);
        $room = Room::create([
            'room_type_id' => $roomType->id,
            'code' => 'R101',
            'name' => 'Room 101',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $booking = Booking::factory()->create([
            'user_id' => $owner->id,
            'room_id' => $room->id,
            'status' => BookingStatus::Confirmed->value,
            'payment_status' => PaymentStatus::Paid->value,
            'check_in' => now()->addDays(5)->toDateString(),
            'check_out' => now()->addDays(7)->toDateString(),
            'nights' => 2,
            'total_amount' => 500000,
        ]);

        $this->actingAs($attacker)
            ->postJson(route('member.booking-changes.calculate', $booking), [
                'room_type_id' => $roomType->id,
                'check_in' => now()->addDays(6)->toDateString(),
                'check_out' => now()->addDays(8)->toDateString(),
                'guest_count' => 1,
            ])
            ->assertStatus(403);

        $this->actingAs($attacker)
            ->post(route('member.booking-cancellations.store', $booking), [
                'reason' => 'Attempted IDOR cancellation',
            ])
            ->assertStatus(403);
    }

    public function test_opt_in_admin_2fa_is_enforced_even_when_require_2fa_is_false(): void
    {
        config(['security.admin_require_2fa' => false]);

        $secret = (new Google2FA())->generateSecretKey();
        $admin = $this->createAdmin();
        $admin->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => now(),
        ])->save();

        $response = $this->post('/admin/login', [
            'email' => $admin->email,
            'password' => 'AdminStrong!123',
        ]);

        $response->assertRedirect(route('admin.two-factor.challenge'));
        $this->get('/admin/dashboard')->assertRedirect(route('admin.two-factor.challenge'));
    }

    public function test_admin_session_invalidated_when_password_changed_after_login(): void
    {
        config(['security.admin_require_2fa' => false]);

        $admin = $this->createAdmin([
            'password_changed_at' => now()->subHour(),
        ]);

        $this->actingAs($admin, 'admin')
            ->withSession([
                'admin_last_activity_at' => now()->timestamp,
                'admin_password_changed_at' => now()->subHour()->timestamp,
            ])
            ->get('/admin/dashboard')
            ->assertStatus(200);

        // Simulate password changed from another device
        $admin->forceFill(['password_changed_at' => now()->addMinute()])->save();

        $this->actingAs($admin, 'admin')
            ->withSession([
                'admin_last_activity_at' => now()->timestamp,
                'admin_password_changed_at' => now()->subHour()->timestamp,
            ])
            ->get('/admin/dashboard')
            ->assertRedirect(route('admin.login'));
    }

    public function test_unverified_user_cannot_download_invoice_by_matching_email_but_signed_url_works(): void
    {
        $unverified = User::factory()->unverified()->create(['email' => 'guest@example.com']);

        $roomType = RoomType::factory()->create(['base_price' => 300000]);
        $room = Room::create([
            'room_type_id' => $roomType->id,
            'code' => 'R201',
            'name' => 'Room 201',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $booking = Booking::factory()->create([
            'user_id' => null,
            'room_id' => $room->id,
            'guest_email' => 'guest@example.com',
            'status' => BookingStatus::Confirmed->value,
            'payment_status' => PaymentStatus::Paid->value,
            'subtotal' => 300000,
            'total_amount' => 300000,
        ]);

        Payment::create([
            'booking_id' => $booking->id,
            'provider' => 'midtrans',
            'provider_order_id' => 'PKS-INV-TEST-1',
            'payment_type' => 'qris',
            'gross_amount' => 300000,
            'status' => PaymentStatus::Paid->value,
            'paid_at' => now(),
        ]);

        $this->actingAs($unverified)
            ->get(route('booking.invoice', $booking->booking_code))
            ->assertStatus(403);

        // Verify InvoiceService finds Paid payment correctly (enum comparison fix)
        $invoiceNumber = app(InvoiceService::class)->generateInvoiceNumber($booking);
        $this->assertStringStartsWith('INV-', $invoiceNumber);
        $booking->load('payments');
        $paidPayment = $booking->payments->firstWhere('status', PaymentStatus::Paid);
        $this->assertNotNull($paidPayment);
        $this->assertEquals('qris', $paidPayment->payment_type);

        // Signed URL works for guest email link without login
        $signedUrl = URL::temporarySignedRoute(
            'booking.invoice',
            now()->addDays(7),
            ['bookingCode' => $booking->booking_code]
        );

        auth()->logout();
        $this->get($signedUrl)
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_pricing_service_does_not_stack_promotion_and_loyalty_points(): void
    {
        $user = User::factory()->create(['loyalty_balance_cache' => 500]);
        LoyaltyTransaction::create([
            'user_id' => $user->id,
            'type' => 'earn',
            'points' => 500,
            'balance_after' => 500,
            'remaining_points' => 500,
            'expires_at' => now()->addMonths(12),
            'description' => 'Test earn',
            'idempotency_key' => 'test:earn:stacking',
        ]);

        $promo = Promotion::create([
            'code' => 'HEMAT50',
            'name' => 'Diskon 50rb',
            'type' => PromotionType::Fixed->value,
            'value' => 50000,
            'minimum_booking_amount' => 100000,
            'maximum_discount' => 50000,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays(10),
            'is_active' => true,
        ]);

        $roomType = RoomType::factory()->create(['base_price' => 300000]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('tidak dapat digabung');

        app(PricingService::class)->calculateFullQuote(
            roomType: $roomType,
            checkIn: Carbon::parse(now()->addDays(2)->toDateString()),
            checkOut: Carbon::parse(now()->addDays(4)->toDateString()),
            promoCode: $promo->code,
            usePoints: true,
            selectedAddons: [],
            user: $user
        );
    }

    public function test_manual_booking_marked_paid_creates_payment_record(): void
    {
        $admin = $this->createAdmin();
        $roomType = RoomType::factory()->create(['base_price' => 250000]);
        $room = Room::create([
            'room_type_id' => $roomType->id,
            'code' => 'M101',
            'name' => 'Manual 101',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $booking = app(BookingService::class)->createManualBooking([
            'room_id' => $room->id,
            'check_in' => now()->addDays(3)->toDateString(),
            'check_out' => now()->addDays(5)->toDateString(),
            'guest_count' => 2,
            'guest_name' => 'Budi Walkin',
            'guest_whatsapp' => '081234567890',
            'source' => 'walk_in',
            'payment_status' => 'paid',
        ], $admin);

        $this->assertEquals(PaymentStatus::Paid, $booking->payment_status);
        $this->assertEquals(1, $booking->payments()->count());
        $payment = $booking->payments()->first();
        $this->assertEquals(PaymentStatus::Paid, $payment->status);
        $this->assertEquals($booking->total_amount, $payment->gross_amount);
        $this->assertEquals('manual', $payment->provider);
    }

    public function test_expire_pending_booking_releases_promo_and_reverses_points(): void
    {
        $user = User::factory()->create(['loyalty_balance_cache' => 25000]);
        $lot = LoyaltyTransaction::create([
            'user_id' => $user->id,
            'type' => 'earn',
            'points' => 25000,
            'balance_after' => 25000,
            'remaining_points' => 25000,
            'expires_at' => now()->addMonths(12),
            'description' => 'Earn lot',
            'idempotency_key' => 'test:earn:expire',
        ]);

        $roomType = RoomType::factory()->create(['base_price' => 250000]);
        $room = Room::create([
            'room_type_id' => $roomType->id,
            'code' => 'E101',
            'name' => 'Expire 101',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $booking = Booking::factory()->create([
            'user_id' => $user->id,
            'room_id' => $room->id,
            'status' => BookingStatus::PendingPayment->value,
            'payment_status' => PaymentStatus::Unpaid->value,
            'payment_expires_at' => now()->subMinutes(5),
            'subtotal' => 250000,
            'total_amount' => 240000,
            'points_redeemed' => 10000,
            'points_discount' => 10000,
        ]);

        app(\App\Services\LoyaltyPointService::class)->redeemForBooking($user, $booking, 10000);
        $this->assertEquals(15000, $lot->fresh()->remaining_points);
        $this->assertEquals(15000, $user->fresh()->loyalty_balance_cache);

        $promo = Promotion::create([
            'code' => 'EXP10',
            'name' => 'Expire Promo',
            'type' => PromotionType::Fixed->value,
            'value' => 10000,
            'minimum_booking_amount' => 0,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays(5),
            'is_active' => true,
        ]);

        $usage = PromotionUsage::create([
            'promotion_id' => $promo->id,
            'booking_id' => $booking->id,
            'user_id' => $user->id,
            'status' => PromotionUsageStatus::Reserved->value,
            'discount_amount' => 10000,
            'reserved_at' => now(),
        ]);

        $expired = app(BookingService::class)->expirePendingBooking($booking);

        $this->assertTrue($expired);
        $this->assertEquals(BookingStatus::Expired, $booking->fresh()->status);
        $this->assertEquals(PromotionUsageStatus::Released, $usage->fresh()->status);
        $this->assertEquals(25000, $lot->fresh()->remaining_points);
        $this->assertEquals(25000, $user->fresh()->loyalty_balance_cache);
    }

    public function test_room_detail_handles_malformed_query_params_and_includes_booking_card_animation(): void
    {
        $roomType = RoomType::factory()->create([
            'name' => 'Twin Bed',
            'slug' => 'twin-bed',
            'capacity' => 2,
            'base_price' => 250000,
            'is_active' => true,
        ]);
        Room::create([
            'room_type_id' => $roomType->id,
            'code' => 'TW01',
            'name' => 'Twin 01',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $response = $this->get('/kamar/twin-bed?check_in=not-a-date&check_out[]=bad&guest_count=999');

        $response->assertStatus(200);
        $response->assertSee('focusBookingCard', false);
        $response->assertSee('highlightForm', false);
    }

    public function test_admin_faq_store_handles_blank_sort_order_without_500(): void
    {
        config(['security.admin_require_2fa' => false]);
        $admin = $this->createAdmin();

        $this->actingAs($admin, 'admin')
            ->withSession(['admin_last_activity_at' => now()->timestamp])
            ->post(route('admin.faqs.store'), [
                'question' => 'Jam berapa check-in?',
                'answer' => 'Mulai pukul 14:00 WITA.',
                'sort_order' => '',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.faqs.index'));

        $this->assertDatabaseHas('faqs', [
            'question' => 'Jam berapa check-in?',
            'sort_order' => 0,
        ]);
    }

    public function test_phone_normalizer_returns_null_for_non_digit_only_input(): void
    {
        $this->assertNull(PhoneNormalizer::normalize('---'));
        $this->assertNull(PhoneNormalizer::normalize('   '));
        $this->assertEquals('6281234567890', PhoneNormalizer::normalize('+62 812-3456-7890'));
    }

    public function test_webhook_challenge_then_accept_is_not_dropped_and_old_expiry_does_not_downgrade_paid_booking(): void
    {
        config(['midtrans.server_key' => 'test-server-key']);

        $roomType = RoomType::factory()->create(['base_price' => 250000]);
        $room = Room::create([
            'room_type_id' => $roomType->id,
            'code' => 'W101',
            'name' => 'Webhook 101',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $booking = Booking::factory()->create([
            'room_id' => $room->id,
            'status' => BookingStatus::PendingPayment->value,
            'payment_status' => PaymentStatus::Pending->value,
            'total_amount' => 250000,
        ]);

        $oldPayment = Payment::create([
            'booking_id' => $booking->id,
            'provider' => 'midtrans',
            'provider_order_id' => 'PKS-OLD-001',
            'attempt_no' => 1,
            'gross_amount' => 250000,
            'status' => PaymentStatus::Pending->value,
        ]);

        $newPayment = Payment::create([
            'booking_id' => $booking->id,
            'provider' => 'midtrans',
            'provider_order_id' => 'PKS-NEW-002',
            'attempt_no' => 2,
            'gross_amount' => 250000,
            'status' => PaymentStatus::Pending->value,
        ]);

        $makePayload = function (string $orderId, string $status, string $statusCode = '200', ?string $fraud = 'accept'): array {
            $gross = '250000.00';
            $sig = hash('sha512', $orderId . $statusCode . $gross . 'test-server-key');
            $p = [
                'order_id' => $orderId,
                'transaction_status' => $status,
                'status_code' => $statusCode,
                'gross_amount' => $gross,
                'signature_key' => $sig,
                'transaction_id' => 'tx-' . uniqid(),
                'payment_type' => 'credit_card',
            ];
            if ($fraud !== null) {
                $p['fraud_status'] = $fraud;
            }
            return $p;
        };

        $service = app(MidtransPaymentService::class);

        // 1. Capture + challenge -> Failed
        $service->handleWebhook($makePayload('PKS-NEW-002', 'capture', '200', 'challenge'));
        $this->assertEquals(PaymentStatus::Failed, $newPayment->fresh()->status);

        // 2. Subsequent capture + accept -> Paid (must NOT be deduplicated away)
        $service->handleWebhook($makePayload('PKS-NEW-002', 'capture', '200', 'accept'));
        $this->assertEquals(PaymentStatus::Paid, $newPayment->fresh()->status);
        $this->assertEquals(BookingStatus::Confirmed, $booking->fresh()->status);
        $this->assertEquals(PaymentStatus::Paid, $booking->fresh()->payment_status);

        // 3. Delayed expire webhook on older payment attempt must NOT downgrade booking.payment_status
        $service->handleWebhook($makePayload('PKS-OLD-001', 'expire', '202', null));
        $this->assertEquals(PaymentStatus::Expired, $oldPayment->fresh()->status);
        $this->assertEquals(PaymentStatus::Paid, $booking->fresh()->payment_status);
    }
}

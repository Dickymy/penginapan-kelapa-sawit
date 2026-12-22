<?php

namespace Tests\Feature\Loyalty;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\LoyaltyTransactionType;
use App\Enums\PaymentStatus;
use App\Models\Admin;
use App\Models\Booking;
use App\Models\LoyaltyTransaction;
use App\Models\PolicyVersion;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Setting;
use App\Models\User;
use App\Services\BookingClaimService;
use App\Services\LoyaltyPointService;
use App\Services\PricingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class RupiahLoyaltyOverhaulTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_earn_points_matches_five_percent_rupiah_parity_for_actual_room_rates(): void
    {
        $service = app(LoyaltyPointService::class);

        $this->assertSame(1, $service->pointValue());
        $this->assertSame(5, $service->earnRatePercent());
        $this->assertSame(5000, $service->minRedeemPoints());

        // Queen Rp100.000 -> 5.000 poin (= Rp5.000)
        $this->assertSame(5000, $service->estimateEarnPoints(100_000));
        // King Rp150.000 -> 7.500 poin (= Rp7.500)
        $this->assertSame(7500, $service->estimateEarnPoints(150_000));
        // Twin Rp200.000 -> 10.000 poin (= Rp10.000)
        $this->assertSame(10000, $service->estimateEarnPoints(200_000));
    }

    public function test_claiming_completed_guest_booking_automatically_awards_points_once(): void
    {
        $user = User::factory()->create([
            'email' => 'guest.member@example.com',
            'email_verified_at' => now(),
            'loyalty_balance_cache' => 0,
        ]);

        $roomType = RoomType::factory()->create(['base_price' => 150_000]);
        $room = Room::factory()->create(['room_type_id' => $roomType->id]);

        $guestBooking = Booking::factory()->create([
            'user_id' => null,
            'room_id' => $room->id,
            'guest_email' => 'guest.member@example.com',
            'source' => BookingSource::Website,
            'status' => BookingStatus::Completed,
            'subtotal' => 150_000,
            'total_amount' => 150_000,
            'eligible_loyalty_amount' => 150_000,
        ]);

        $response = $this->actingAs($user)
            ->post(route('member.claim.claim', $guestBooking));

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertStringContainsString('7.500 poin', (string) session('success'));

        $this->assertSame($user->id, $guestBooking->fresh()->user_id);
        $this->assertSame(7500, app(LoyaltyPointService::class)->getBalance($user->fresh()));
        $this->assertSame(7500, $user->fresh()->loyalty_balance_cache);

        // Idempotent if awardForCompletedBooking is invoked again
        app(LoyaltyPointService::class)->awardForCompletedBooking($guestBooking->fresh());
        $this->assertSame(1, LoyaltyTransaction::where('booking_id', $guestBooking->id)->count());
    }

    public function test_claiming_non_completed_guest_booking_does_not_award_points_yet(): void
    {
        $user = User::factory()->create([
            'email' => 'pending.claim@example.com',
            'email_verified_at' => now(),
        ]);

        $guestBooking = Booking::factory()->create([
            'user_id' => null,
            'guest_email' => 'pending.claim@example.com',
            'source' => BookingSource::Website,
            'status' => BookingStatus::Confirmed,
            'eligible_loyalty_amount' => 200_000,
        ]);

        app(BookingClaimService::class)->claimByEmail($user, $guestBooking);

        $this->assertSame($user->id, $guestBooking->fresh()->user_id);
        $this->assertSame(0, app(LoyaltyPointService::class)->getBalance($user->fresh()));
    }

    public function test_manual_booking_linked_to_member_awards_points_on_completion_for_eligible_sources(): void
    {
        $admin = Admin::factory()->create();
        $member = User::factory()->create([
            'name' => 'Tamu Langganan',
            'email' => 'langganan@example.com',
            'whatsapp' => '6281234567890',
            'loyalty_balance_cache' => 0,
        ]);

        $roomType = RoomType::factory()->create(['base_price' => 200_000]);
        $room = Room::factory()->create(['room_type_id' => $roomType->id, 'is_active' => true]);

        $response = $this->actingAs($admin, 'admin')
            ->post(route('admin.bookings.store'), [
                'user_id' => $member->id,
                'room_id' => $room->id,
                'check_in' => today()->addDay()->format('Y-m-d'),
                'check_out' => today()->addDays(2)->format('Y-m-d'),
                'guest_count' => 2,
                'guest_name' => 'Tamu Langganan',
                'guest_email' => 'langganan@example.com',
                'guest_whatsapp' => '081234567890',
                'source' => BookingSource::Whatsapp->value,
                'price_per_night' => 200_000,
                'payment_status' => PaymentStatus::Paid->value,
            ]);

        $response->assertRedirect();

        $booking = Booking::latest('id')->firstOrFail();
        $this->assertSame($member->id, $booking->user_id);

        // Complete booking -> member earns 5% of Rp200.000 = 10.000 poin
        $booking->update(['status' => BookingStatus::Completed->value]);
        app(LoyaltyPointService::class)->awardForCompletedBooking($booking->fresh());

        $this->assertSame(10000, app(LoyaltyPointService::class)->getBalance($member->fresh()));
    }

    public function test_checkout_automatic_points_toggle_redeems_1_to_1_rupiah_on_server(): void
    {
        PolicyVersion::create([
            'policy_key' => 'guest_policy',
            'version' => 'v1.0',
            'title' => 'Kebijakan Penginapan',
            'content' => 'Aturan menginap standar.',
            'is_current' => true,
            'published_at' => now(),
        ]);

        $member = User::factory()->create([
            'email_verified_at' => now(),
            'whatsapp' => '6281234567890',
            'loyalty_balance_cache' => 15_000,
        ]);

        LoyaltyTransaction::create([
            'user_id' => $member->id,
            'type' => LoyaltyTransactionType::Earn->value,
            'points' => 15_000,
            'balance_after' => 15_000,
            'remaining_points' => 15_000,
            'description' => 'Saldo awal test',
            'expires_at' => now()->addMonths(12),
            'idempotency_key' => 'test:checkout:seed',
        ]);

        $roomType = RoomType::factory()->create(['base_price' => 150_000, 'capacity' => 2, 'is_active' => true]);
        Room::factory()->create(['room_type_id' => $roomType->id, 'is_active' => true]);

        $response = $this->actingAs($member)->post(route('booking.store'), [
            'room_type_id' => $roomType->id,
            'check_in' => today()->addDays(2)->format('Y-m-d'),
            'check_out' => today()->addDays(3)->format('Y-m-d'),
            'guest_count' => 2,
            'guest_name' => $member->name,
            'guest_email' => $member->email,
            'guest_whatsapp' => '081234567890',
            'policy_accepted' => '1',
            'idempotency_key' => 'idem-checkout-points-1to1',
            'use_points' => '1',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $booking = Booking::where('user_id', $member->id)->latest('id')->firstOrFail();
        // Subtotal 150.000, cap 20% = 30.000, saldo 15.000 -> pakai semua 15.000 poin = potongan Rp15.000
        $this->assertSame(15_000, $booking->points_redeemed);
        $this->assertSame(15_000, $booking->points_discount);
        $this->assertSame(135_000, $booking->total_amount);
        $this->assertSame(135_000, $booking->eligible_loyalty_amount);
        $this->assertSame(0, app(LoyaltyPointService::class)->getSpendableBalance($member->fresh()));
    }

    public function test_negative_manual_adjustment_consumes_reversal_lots_fifo_and_ignores_expired_lots(): void
    {
        $admin = Admin::factory()->create();
        $user = User::factory()->create(['loyalty_balance_cache' => 15_000]);

        // Expired lot (5.000) -> should be auto-expired first before deduction
        $expiredLot = LoyaltyTransaction::create([
            'user_id' => $user->id,
            'type' => LoyaltyTransactionType::Earn->value,
            'points' => 5_000,
            'balance_after' => 5_000,
            'remaining_points' => 5_000,
            'description' => 'Lot sudah expired',
            'expires_at' => now()->subDay(),
            'idempotency_key' => 'test:adj:expired',
        ]);

        // Active Reversal lot (10.000)
        $reversalLot = LoyaltyTransaction::create([
            'user_id' => $user->id,
            'type' => LoyaltyTransactionType::Reversal->value,
            'points' => 10_000,
            'balance_after' => 15_000,
            'remaining_points' => 10_000,
            'description' => 'Reversal aktif',
            'expires_at' => now()->addDays(20),
            'idempotency_key' => 'test:adj:reversal',
        ]);

        $service = app(LoyaltyPointService::class);
        $service->adjustPoints($user, -4_000, 'Koreksi poin', $admin);

        $this->assertSame(0, $expiredLot->fresh()->remaining_points);
        $this->assertSame(6_000, $reversalLot->fresh()->remaining_points);
        $this->assertSame(6_000, $service->getBalance($user->fresh()));
        $this->assertSame(6_000, $service->getSpendableBalance($user->fresh()));
        $this->assertSame(6_000, $user->fresh()->loyalty_balance_cache);
    }

    public function test_admin_can_update_loyalty_settings_and_rules_take_effect_immediately(): void
    {
        $admin = Admin::factory()->create();
        $member = User::factory()->create();

        // Authorization failure for non-admin
        $this->actingAs($member)
            ->put(route('admin.settings.update', 'loyalty'), [
                'enabled' => '1',
                'earn_rate_percent' => 10,
                'min_redeem' => 5000,
                'max_redemption_percent' => 25,
                'expiry_months' => 12,
            ])
            ->assertRedirect(route('admin.login'));

        // Validation failure (earn_rate_percent > 25, min_redeem < 1000)
        $this->actingAs($admin, 'admin')
            ->put(route('admin.settings.update', 'loyalty'), [
                'enabled' => '1',
                'earn_rate_percent' => 99,
                'min_redeem' => 50,
                'max_redemption_percent' => 80,
                'expiry_months' => 0,
            ])
            ->assertSessionHasErrors([
                'earn_rate_percent',
                'min_redeem',
                'max_redemption_percent',
                'expiry_months',
            ]);

        // Happy path update
        $this->actingAs($admin, 'admin')
            ->put(route('admin.settings.update', 'loyalty'), [
                'enabled' => '1',
                'earn_rate_percent' => 10,
                'min_redeem' => 10000,
                'max_redemption_percent' => 25,
                'expiry_months' => 12,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $service = app(LoyaltyPointService::class);
        $this->assertSame(10, $service->earnRatePercent());
        $this->assertSame(10000, $service->minRedeemPoints());
        $this->assertSame(25, $service->maxRedemptionPercent());
        $this->assertSame(12, $service->expiryMonths());
        $this->assertSame(15_000, $service->estimateEarnPoints(150_000));

        // Disabling loyalty stops earning & redemption cleanly
        Setting::set('loyalty', 'enabled', false, $admin->id, 'boolean', false);
        $this->assertFalse($service->isEnabled());
        $this->assertSame(0, $service->estimateEarnPoints(150_000));

        $roomType = RoomType::factory()->create(['base_price' => 200_000]);
        $quote = app(PricingService::class)->calculateFullQuote(
            $roomType,
            Carbon::today()->addDay(),
            Carbon::today()->addDays(2),
            null,
            true,
            [],
            $member
        );
        $this->assertSame(0, $quote['points_discount']);
        $this->assertSame(0, $quote['points_redeemed']);
    }

    public function test_admin_loyalty_index_displays_liability_stats_and_balance_filter(): void
    {
        $admin = Admin::factory()->create();
        $userWithPoints = User::factory()->create([
            'name' => 'Member Berpoin',
            'loyalty_balance_cache' => 12_500,
        ]);
        $userZero = User::factory()->create([
            'name' => 'Member Kosong',
            'loyalty_balance_cache' => 0,
        ]);

        LoyaltyTransaction::create([
            'user_id' => $userWithPoints->id,
            'type' => LoyaltyTransactionType::Earn->value,
            'points' => 12_500,
            'balance_after' => 12_500,
            'remaining_points' => 12_500,
            'description' => 'Earn test',
            'expires_at' => now()->addDays(15),
            'idempotency_key' => 'test:admin:stats',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.loyalty.index'))
            ->assertOk()
            ->assertSee('Poin Aktif')
            ->assertSee('12.500')
            ->assertSee('Rp12.500')
            ->assertSee('Member Berpoin')
            ->assertSee('Member Kosong');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.loyalty.index', ['filter' => 'has_balance']))
            ->assertOk()
            ->assertSee('Member Berpoin')
            ->assertDontSee('Member Kosong');
    }
}

<?php

namespace Tests\Feature\Booking;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingChangeRequest;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use App\Services\BookingService;
use App\Services\LoyaltyPointService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingAutoCompleteTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function makeBooking(User $user, array $overrides = []): Booking
    {
        $roomType = RoomType::factory()->create(['base_price' => 200000, 'is_active' => true]);
        $room = Room::factory()->create(['room_type_id' => $roomType->id, 'is_active' => true]);

        return Booking::factory()->create(array_merge([
            'user_id' => $user->id,
            'room_id' => $room->id,
            'room_type_name_snapshot' => $roomType->name,
            'room_name_snapshot' => $room->name,
            'source' => BookingSource::Website,
            'status' => BookingStatus::Confirmed,
            'total_amount' => 200000,
            'eligible_loyalty_amount' => 200000,
            'needs_attention' => false,
        ], $overrides));
    }

    public function test_ended_confirmed_booking_auto_completes_through_valid_chain_and_awards_points_idempotently(): void
    {
        // Matches user's real-world scenario: 16 Dec 23:45 WITA, stay 15 Dec - 16 Dec (checkout 13:00 + 2h grace = 15:00)
        Carbon::setTestNow(Carbon::create(2026, 12, 16, 23, 45, 0, 'Asia/Makassar'));
        config([
            'booking.check_out_time' => '13:00',
            'booking.auto_complete_enabled' => true,
            'booking.auto_complete_grace_hours' => 2,
            'booking.auto_complete_confirmed' => true,
        ]);

        $user = User::factory()->create(['email_verified_at' => now()]);
        $ended = $this->makeBooking($user, [
            'check_in' => '2026-12-15',
            'check_out' => '2026-12-16',
            'nights' => 1,
        ]);

        $service = app(BookingService::class);
        $this->assertTrue($service->autoCompleteBooking($ended));

        $ended->refresh();
        $this->assertSame(BookingStatus::Completed, $ended->status);
        $this->assertNotNull($ended->checked_in_at);
        $this->assertNotNull($ended->checked_out_at);
        $this->assertNotNull($ended->completed_at);

        // Full status history chain written with actor_type = system
        $transitions = $ended->statusHistories()->orderBy('id')->get()
            ->map(fn ($h) => "{$h->from_status}->{$h->to_status}:{$h->actor_type}")
            ->all();
        $this->assertSame([
            'confirmed->checked_in:system',
            'checked_in->checked_out:system',
            'checked_out->completed:system',
        ], $transitions);

        // Loyalty points awarded once (200,000 * 5% = 10,000 points = Rp10,000)
        $this->assertSame(10000, app(LoyaltyPointService::class)->getBalance($user->fresh()));

        // Re-running is idempotent
        $this->assertFalse($service->autoCompleteBooking($ended));
        $this->assertSame(10000, app(LoyaltyPointService::class)->getBalance($user->fresh()));
    }

    public function test_cutoff_respects_checkout_time_plus_grace_hours_and_ongoing_stays(): void
    {
        config([
            'booking.check_out_time' => '13:00',
            'booking.auto_complete_grace_hours' => 2,
        ]);

        $user = User::factory()->create(['email_verified_at' => now()]);
        $service = app(BookingService::class);

        // 14:59 WITA on checkout day -> still inside grace window (cutoff 15:00)
        Carbon::setTestNow(Carbon::create(2026, 12, 16, 14, 59, 0, 'Asia/Makassar'));
        $sameDayCheckout = $this->makeBooking($user, [
            'check_in' => '2026-12-15',
            'check_out' => '2026-12-16',
            'nights' => 1,
        ]);
        $ongoingMultiNight = $this->makeBooking($user, [
            'check_in' => '2026-12-15',
            'check_out' => '2026-12-18',
            'nights' => 3,
        ]);
        $checkInToday = $this->makeBooking($user, [
            'check_in' => '2026-12-16',
            'check_out' => '2026-12-17',
            'nights' => 1,
        ]);

        $this->assertFalse($service->isEligibleForAutoComplete($sameDayCheckout));
        $this->assertFalse($service->isEligibleForAutoComplete($ongoingMultiNight));
        $this->assertFalse($service->isEligibleForAutoComplete($checkInToday));

        // 15:00 WITA on checkout day -> sameDayCheckout becomes eligible, ongoing stays do NOT
        Carbon::setTestNow(Carbon::create(2026, 12, 16, 15, 0, 0, 'Asia/Makassar'));
        $this->assertTrue($service->isEligibleForAutoComplete($sameDayCheckout));
        $this->assertFalse($service->isEligibleForAutoComplete($ongoingMultiNight));
        $this->assertFalse($service->isEligibleForAutoComplete($checkInToday));
    }

    public function test_pending_change_request_and_needs_attention_bookings_are_protected(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 20, 18, 0, 0, 'Asia/Makassar'));

        $user = User::factory()->create(['email_verified_at' => now()]);

        $withPendingChange = $this->makeBooking($user, [
            'check_in' => '2026-12-15',
            'check_out' => '2026-12-16',
            'nights' => 1,
        ]);
        BookingChangeRequest::create([
            'booking_id' => $withPendingChange->id,
            'user_id' => $user->id,
            'type' => 'reschedule',
            'original_data' => ['check_in' => '2026-12-15'],
            'requested_data' => ['check_in' => '2026-12-25'],
            'price_difference' => 0,
            'status' => 'pending',
        ]);

        $needsAttention = $this->makeBooking($user, [
            'check_in' => '2026-12-15',
            'check_out' => '2026-12-16',
            'nights' => 1,
            'needs_attention' => true,
        ]);

        $count = app(BookingService::class)->autoCompleteEndedBookings();
        $this->assertSame(0, $count);
        $this->assertSame(BookingStatus::Confirmed, $withPendingChange->fresh()->status);
        $this->assertSame(BookingStatus::Confirmed, $needsAttention->fresh()->status);
    }

    public function test_checked_in_and_checked_out_bookings_auto_complete_via_command(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 16, 0, 0, 'Asia/Makassar'));

        $user = User::factory()->create(['email_verified_at' => now()]);
        $checkedIn = $this->makeBooking($user, [
            'status' => BookingStatus::CheckedIn,
            'check_in' => '2026-12-16',
            'check_out' => '2026-12-18',
            'checked_in_at' => '2026-12-16 14:00:00',
        ]);
        $checkedOut = $this->makeBooking($user, [
            'status' => BookingStatus::CheckedOut,
            'check_in' => '2026-12-17',
            'check_out' => '2026-12-19',
            'checked_in_at' => '2026-12-17 14:00:00',
            'checked_out_at' => '2026-12-18 12:00:00', // > 2h ago
        ]);

        $this->artisan('booking:auto-complete', ['--dry-run' => true])
            ->expectsOutputToContain('[Dry Run] Ditemukan 2 booking')
            ->assertExitCode(0);

        $this->assertSame(BookingStatus::CheckedIn, $checkedIn->fresh()->status);
        $this->assertSame(BookingStatus::CheckedOut, $checkedOut->fresh()->status);

        $this->artisan('booking:auto-complete')
            ->expectsOutputToContain('Berhasil menyelesaikan otomatis 2 booking.')
            ->assertExitCode(0);

        $this->assertSame(BookingStatus::Completed, $checkedIn->fresh()->status);
        $this->assertSame(BookingStatus::Completed, $checkedOut->fresh()->status);
    }

    public function test_visiting_member_bookings_proactively_moves_ended_stays_to_completed(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 16, 23, 45, 0, 'Asia/Makassar'));

        $user = User::factory()->create(['email_verified_at' => now(), 'whatsapp' => '6281234567890']);

        $ended = $this->makeBooking($user, [
            'booking_code' => 'BKG-202612-0008',
            'check_in' => '2026-12-15',
            'check_out' => '2026-12-16',
            'nights' => 1,
        ]);
        $today = $this->makeBooking($user, [
            'booking_code' => 'BKG-202612-0009',
            'check_in' => '2026-12-16',
            'check_out' => '2026-12-17',
            'nights' => 1,
        ]);

        // Active tab shows ONLY today's stay; ended stay moved automatically to Completed!
        $this->actingAs($user)
            ->get(route('member.bookings.index', ['tab' => 'active']))
            ->assertOk()
            ->assertSee('BKG-202612-0009')
            ->assertDontSee('BKG-202612-0008');

        $this->assertSame(BookingStatus::Completed, $ended->fresh()->status);
        $this->assertSame(BookingStatus::Confirmed, $today->fresh()->status);

        // Completed tab now contains the ended stay
        $this->actingAs($user)
            ->get(route('member.bookings.index', ['tab' => 'completed']))
            ->assertOk()
            ->assertSee('BKG-202612-0008');
    }
}

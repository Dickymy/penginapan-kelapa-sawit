<?php

namespace Tests\Feature\Member;

use App\Enums\BookingStatus;
use App\Models\Admin;
use App\Models\Booking;
use App\Models\BookingChangeRequest;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Setting;
use App\Models\User;
use App\Services\BookingChangeService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingChangeCutoffTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function createBookingAtOffset(User $user, int $daysFromToday, int $nights = 2): array
    {
        $roomType = RoomType::factory()->create([
            'name' => 'Deluxe',
            'capacity' => 2,
            'base_price' => 250000,
            'is_active' => true,
        ]);
        $room = Room::factory()->create([
            'room_type_id' => $roomType->id,
            'is_active' => true,
        ]);

        $checkIn = today()->addDays($daysFromToday);
        $checkOut = $checkIn->copy()->addDays($nights);

        $booking = Booking::factory()->create([
            'user_id' => $user->id,
            'room_id' => $room->id,
            'room_type_name_snapshot' => $roomType->name,
            'room_name_snapshot' => $room->name,
            'status' => BookingStatus::Confirmed,
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'nights' => $nights,
            'guest_count' => 2,
            'total_amount' => 250000 * $nights,
        ]);

        return [$booking, $roomType, $room];
    }

    public function test_eligibility_matrix_for_past_h0_h1_h2_and_h3(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 10, 0, 0, 'Asia/Makassar'));
        config([
            'booking.change_min_days_before_checkin' => 2,
            'booking.cancel_min_days_before_checkin' => 1,
        ]);

        $user = User::factory()->create(['email_verified_at' => now()]);
        $service = app(BookingChangeService::class);

        [$past] = $this->createBookingAtOffset($user, -1);
        [$h0] = $this->createBookingAtOffset($user, 0);
        [$h1] = $this->createBookingAtOffset($user, 1);
        [$h2] = $this->createBookingAtOffset($user, 2);
        [$h3] = $this->createBookingAtOffset($user, 3);

        $pastElig = $service->eligibility($past);
        $this->assertFalse($pastElig['can_change']);
        $this->assertSame('past', $pastElig['change_block_reason']);
        $this->assertFalse($pastElig['can_cancel']);

        $h0Elig = $service->eligibility($h0);
        $this->assertFalse($h0Elig['can_change']);
        $this->assertSame('within_cutoff', $h0Elig['change_block_reason']);
        $this->assertFalse($h0Elig['can_cancel']);

        $h1Elig = $service->eligibility($h1);
        $this->assertFalse($h1Elig['can_change']);
        $this->assertSame('within_cutoff', $h1Elig['change_block_reason']);
        $this->assertTrue($h1Elig['can_cancel']);

        $h2Elig = $service->eligibility($h2);
        $this->assertTrue($h2Elig['can_change']);
        $this->assertNull($h2Elig['change_block_reason']);
        $this->assertTrue($h2Elig['can_cancel']);
        $this->assertSame('2026-12-18', $h2Elig['change_deadline']->format('Y-m-d'));

        $h3Elig = $service->eligibility($h3);
        $this->assertTrue($h3Elig['can_change']);
        $this->assertTrue($h3Elig['can_cancel']);
        $this->assertSame('2026-12-19', $h3Elig['change_deadline']->format('Y-m-d'));
    }

    public function test_midnight_wita_boundary_closes_change_at_00_00_on_h1(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $service = app(BookingChangeService::class);

        // 23:59 WITA on 18 Dec for 20 Dec check-in -> still H-2 (allowed)
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 23, 59, 0, 'Asia/Makassar'));
        [$booking] = $this->createBookingAtOffset($user, 2);
        $this->assertTrue($service->eligibility($booking)['can_change']);

        // 00:00 WITA on 19 Dec -> now H-1 (blocked)
        Carbon::setTestNow(Carbon::create(2026, 12, 19, 0, 0, 0, 'Asia/Makassar'));
        $elig = $service->eligibility($booking);
        $this->assertFalse($elig['can_change']);
        $this->assertSame('within_cutoff', $elig['change_block_reason']);
    }

    public function test_h0_and_h1_bookings_are_blocked_on_form_preview_and_submit(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 12, 0, 0, 'Asia/Makassar'));
        $user = User::factory()->create(['email_verified_at' => now()]);

        foreach ([0, 1] as $offset) {
            [$booking, $roomType] = $this->createBookingAtOffset($user, $offset);

            $this->actingAs($user)
                ->get(route('member.booking-changes.create', $booking))
                ->assertRedirect(route('member.bookings.show', $booking))
                ->assertSessionHas('error');

            $this->actingAs($user)
                ->postJson(route('member.booking-changes.calculate', $booking), [
                    'check_in' => today()->addDays(5)->format('Y-m-d'),
                    'check_out' => today()->addDays(7)->format('Y-m-d'),
                    'room_type_id' => $roomType->id,
                    'guest_count' => 2,
                ])
                ->assertStatus(422)
                ->assertJsonPath('is_available', false);

            $this->actingAs($user)
                ->post(route('member.booking-changes.store', $booking), [
                    'check_in' => today()->addDays(5)->format('Y-m-d'),
                    'check_out' => today()->addDays(7)->format('Y-m-d'),
                    'room_type_id' => $roomType->id,
                    'guest_count' => 2,
                ])
                ->assertRedirect()
                ->assertSessionHas('error');

            $this->assertDatabaseCount('booking_change_requests', 0);
        }
    }

    public function test_requesting_new_checkin_date_closer_than_min_days_is_rejected(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 12, 0, 0, 'Asia/Makassar'));
        $user = User::factory()->create(['email_verified_at' => now()]);
        [$booking, $roomType] = $this->createBookingAtOffset($user, 5);

        // Moving H-5 booking to tomorrow (H+1) must be rejected
        $this->actingAs($user)
            ->postJson(route('member.booking-changes.calculate', $booking), [
                'check_in' => today()->addDay()->format('Y-m-d'),
                'check_out' => today()->addDays(3)->format('Y-m-d'),
                'room_type_id' => $roomType->id,
                'guest_count' => 2,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['check_in']);

        $this->actingAs($user)
            ->post(route('member.booking-changes.store', $booking), [
                'check_in' => today()->addDay()->format('Y-m-d'),
                'check_out' => today()->addDays(3)->format('Y-m-d'),
                'room_type_id' => $roomType->id,
                'guest_count' => 2,
            ])
            ->assertSessionHasErrors(['check_in']);

        // Moving H-5 booking to H+2 is allowed
        $this->actingAs($user)
            ->postJson(route('member.booking-changes.calculate', $booking), [
                'check_in' => today()->addDays(2)->format('Y-m-d'),
                'check_out' => today()->addDays(4)->format('Y-m-d'),
                'room_type_id' => $roomType->id,
                'guest_count' => 2,
            ])
            ->assertOk()
            ->assertJsonPath('is_available', true);
    }

    public function test_detail_page_at_h1_hides_change_shows_cutoff_notice_whatsapp_and_keeps_cancel(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 12, 0, 0, 'Asia/Makassar'));
        Setting::set('contact', 'whatsapp', '081234567890');

        $user = User::factory()->create(['email_verified_at' => now()]);
        [$h1Booking] = $this->createBookingAtOffset($user, 1);

        $this->actingAs($user)
            ->get(route('member.bookings.show', $h1Booking))
            ->assertOk()
            ->assertDontSee('Ajukan Perubahan Jadwal')
            ->assertSee('Ajukan Pembatalan')
            ->assertSee('maksimal H-2 sebelum tanggal check-in')
            ->assertSee('Hubungi Resepsionis via WhatsApp');

        // Cancellation preview at H-1 still works with 50% refund penalty
        $preview = app(BookingChangeService::class)->previewCancellation($h1Booking);
        $this->assertTrue($preview['is_eligible']);
        $this->assertTrue($preview['penalty_applied']);
        $this->assertSame(intdiv($h1Booking->total_amount, 2), $preview['refundable_amount']);

        // At H-2, both buttons and deadline hint are visible
        [$h2Booking] = $this->createBookingAtOffset($user, 2);
        $this->actingAs($user)
            ->get(route('member.bookings.show', $h2Booking))
            ->assertOk()
            ->assertSee('Ajukan Perubahan Jadwal')
            ->assertSee('Ajukan Pembatalan')
            ->assertSee('Batas pengajuan perubahan jadwal');
    }

    public function test_config_override_changes_cutoff_window(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 12, 0, 0, 'Asia/Makassar'));
        config(['booking.change_min_days_before_checkin' => 3]);

        $user = User::factory()->create(['email_verified_at' => now()]);
        $service = app(BookingChangeService::class);

        [$h2] = $this->createBookingAtOffset($user, 2);
        [$h3] = $this->createBookingAtOffset($user, 3);

        $this->assertFalse($service->eligibility($h2)['can_change']);
        $this->assertTrue($service->eligibility($h3)['can_change']);
    }

    public function test_admin_sees_cutoff_warning_on_pending_request_and_can_still_approve(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 12, 0, 0, 'Asia/Makassar'));

        $admin = Admin::factory()->create();
        $user = User::factory()->create(['email_verified_at' => now()]);
        [$booking, $roomType, $room] = $this->createBookingAtOffset($user, 1);

        $changeRequest = BookingChangeRequest::create([
            'booking_id' => $booking->id,
            'user_id' => $user->id,
            'type' => 'reschedule',
            'original_data' => [
                'check_in' => $booking->check_in->format('Y-m-d'),
                'check_out' => $booking->check_out->format('Y-m-d'),
                'room_type_id' => $roomType->id,
                'room_id' => $room->id,
                'guest_count' => 2,
                'total_amount' => $booking->total_amount,
            ],
            'requested_data' => [
                'check_in' => today()->addDays(4)->format('Y-m-d'),
                'check_out' => today()->addDays(6)->format('Y-m-d'),
                'room_type_id' => $roomType->id,
                'room_type_name' => $roomType->name,
                'room_id' => $room->id,
                'guest_count' => 2,
                'addon_details' => [],
                'new_total' => $booking->total_amount,
            ],
            'price_difference' => 0,
            'status' => 'pending',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.booking-changes.show', $changeRequest))
            ->assertOk()
            ->assertSee('melewati batas pengajuan member H-2');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.booking-changes.approve', $changeRequest))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('approved', $changeRequest->fresh()->status);
    }
}

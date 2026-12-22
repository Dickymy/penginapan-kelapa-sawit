<?php

namespace Tests\Feature\Member;

use App\Enums\BookingStatus;
use App\Models\Admin;
use App\Models\Booking;
use App\Models\BookingChangeRequest;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use App\Services\BookingChangeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BookingChangeFlowTest extends TestCase
{
    use RefreshDatabase;

    private function createConfirmedBookingForUser(User $user, ?RoomType $roomType = null, ?Room $room = null): Booking
    {
        $roomType ??= RoomType::factory()->create([
            'name' => 'Standard Teras',
            'capacity' => 2,
            'base_price' => 200000,
            'is_active' => true,
        ]);

        $room ??= Room::factory()->create([
            'room_type_id' => $roomType->id,
        ]);

        return Booking::factory()->create([
            'user_id' => $user->id,
            'room_id' => $room->id,
            'room_type_name_snapshot' => $roomType->name,
            'room_name_snapshot' => $room->name,
            'status' => BookingStatus::Confirmed,
            'check_in' => today()->addDays(5),
            'check_out' => today()->addDays(7),
            'nights' => 2,
            'guest_count' => 2,
            'price_per_night_snapshot' => 200000,
            'subtotal' => 400000,
            'total_amount' => 400000,
            'eligible_loyalty_amount' => 400000,
        ]);
    }

    public function test_change_form_renders_stepper_and_capacity_without_confusing_type_dropdown(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $booking = $this->createConfirmedBookingForUser($user);

        $response = $this->actingAs($user)->get(route('member.booking-changes.create', $booking));

        $response->assertOk();
        $response->assertSee('Ajukan Perubahan Booking');
        $response->assertSee('Kurangi jumlah tamu');
        $response->assertSee('Tambah jumlah tamu');
        $response->assertSee('Kapasitas standar');
        $response->assertDontSee('id="change-type"', false);
    }

    public function test_guest_count_above_room_limit_is_rejected_on_preview_and_submit(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $standardType = RoomType::factory()->create([
            'name' => 'Standard',
            'capacity' => 2,
            'base_price' => 200000,
            'is_active' => true,
        ]);
        $booking = $this->createConfirmedBookingForUser($user, $standardType);

        // 5 guests exceeds max 4 for a 2-capacity room
        $this->actingAs($user)
            ->postJson(route('member.booking-changes.calculate', $booking), [
                'check_in' => today()->addDays(5)->format('Y-m-d'),
                'check_out' => today()->addDays(7)->format('Y-m-d'),
                'room_type_id' => $standardType->id,
                'guest_count' => 5,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['guest_count']);

        $this->actingAs($user)
            ->post(route('member.booking-changes.store', $booking), [
                'check_in' => today()->addDays(5)->format('Y-m-d'),
                'check_out' => today()->addDays(7)->format('Y-m-d'),
                'room_type_id' => $standardType->id,
                'guest_count' => 5,
            ])
            ->assertSessionHasErrors(['guest_count']);

        // A room type whose own capacity is 6 allows up to 6 guests, rejects 7
        $familyType = RoomType::factory()->create([
            'name' => 'Family Suite',
            'capacity' => 6,
            'base_price' => 500000,
            'is_active' => true,
        ]);
        Room::factory()->create(['room_type_id' => $familyType->id]);

        $this->actingAs($user)
            ->postJson(route('member.booking-changes.calculate', $booking), [
                'check_in' => today()->addDays(5)->format('Y-m-d'),
                'check_out' => today()->addDays(7)->format('Y-m-d'),
                'room_type_id' => $familyType->id,
                'guest_count' => 6,
            ])
            ->assertOk()
            ->assertJsonPath('is_available', true)
            ->assertJsonPath('max_guests', 6);

        $this->actingAs($user)
            ->postJson(route('member.booking-changes.calculate', $booking), [
                'check_in' => today()->addDays(5)->format('Y-m-d'),
                'check_out' => today()->addDays(7)->format('Y-m-d'),
                'room_type_id' => $familyType->id,
                'guest_count' => 7,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['guest_count']);
    }

    public function test_submitting_unchanged_booking_is_rejected(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $booking = $this->createConfirmedBookingForUser($user);

        $response = $this->actingAs($user)->post(route('member.booking-changes.store', $booking), [
            'check_in' => $booking->check_in->format('Y-m-d'),
            'check_out' => $booking->check_out->format('Y-m-d'),
            'room_type_id' => $booking->room->room_type_id,
            'guest_count' => $booking->guest_count,
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseCount('booking_change_requests', 0);
    }

    public function test_change_type_is_auto_detected_and_notes_saved(): void
    {
        Mail::fake();

        $user = User::factory()->create(['email_verified_at' => now()]);
        $booking = $this->createConfirmedBookingForUser($user);

        $response = $this->actingAs($user)->post(route('member.booking-changes.store', $booking), [
            'check_in' => today()->addDays(8)->format('Y-m-d'),
            'check_out' => today()->addDays(11)->format('Y-m-d'),
            'room_type_id' => $booking->room->room_type_id,
            'guest_count' => 3,
            'notes' => 'Jadwal pesawat bergeser 3 hari.',
        ]);

        $response->assertRedirect(route('member.bookings.show', $booking));

        $req = BookingChangeRequest::first();
        $this->assertNotNull($req);
        $this->assertSame('reschedule', $req->type);
        $this->assertSame('Perubahan Jadwal', $req->typeLabel());
        $this->assertSame(200000, $req->price_difference); // 3 nights (600k) - 2 nights (400k)
        $this->assertSame('Jadwal pesawat bergeser 3 hari.', $req->requested_data['notes']);

        // Booking Detail renders Indonesian label, notes, and cancel button
        $detail = $this->actingAs($user)->get(route('member.bookings.show', $booking));
        $detail->assertOk();
        $detail->assertSee('Perubahan Jadwal');
        $detail->assertSee('Jadwal pesawat bergeser 3 hari.');
        $detail->assertSee('Batalkan Pengajuan');
    }

    public function test_member_can_cancel_own_pending_change_request_and_other_users_cannot(): void
    {
        Mail::fake();

        $owner = User::factory()->create(['email_verified_at' => now()]);
        $otherUser = User::factory()->create(['email_verified_at' => now()]);
        $booking = $this->createConfirmedBookingForUser($owner);

        $this->actingAs($owner)->post(route('member.booking-changes.store', $booking), [
            'check_in' => $booking->check_in->format('Y-m-d'),
            'check_out' => $booking->check_out->format('Y-m-d'),
            'room_type_id' => $booking->room->room_type_id,
            'guest_count' => 3,
        ])->assertRedirect(route('member.bookings.show', $booking));

        $req = BookingChangeRequest::firstOrFail();
        $this->assertSame('guest_update', $req->type);

        // Another user cannot cancel
        $this->actingAs($otherUser)
            ->patch(route('member.booking-changes.cancel', $req))
            ->assertForbidden();

        // Owner cancels their pending request
        $this->actingAs($owner)
            ->patch(route('member.booking-changes.cancel', $req))
            ->assertRedirect(route('member.bookings.show', $booking));

        $this->assertSame('cancelled', $req->fresh()->status);

        // Owner can open the change form again right away
        $this->actingAs($owner)
            ->get(route('member.booking-changes.create', $booking))
            ->assertOk();
    }

    public function test_admin_approval_falls_back_to_another_room_of_same_type_and_writes_history(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $admin = Admin::factory()->create();

        $oldType = RoomType::factory()->create(['name' => 'Standard', 'capacity' => 2, 'base_price' => 200000]);
        $deluxeType = RoomType::factory()->create(['name' => 'Deluxe', 'capacity' => 2, 'base_price' => 200000]);
        $deluxeRoom1 = Room::factory()->create(['room_type_id' => $deluxeType->id, 'name' => 'Deluxe 1']);
        $deluxeRoom2 = Room::factory()->create(['room_type_id' => $deluxeType->id, 'name' => 'Deluxe 2']);

        $booking = $this->createConfirmedBookingForUser($user, $oldType);

        $service = app(BookingChangeService::class);
        $changeReq = $service->submitRequest($booking, [
            'check_in' => $booking->check_in->format('Y-m-d'),
            'check_out' => $booking->check_out->format('Y-m-d'),
            'room_type_id' => $deluxeType->id,
            'guest_count' => 2,
        ], null, $user->id);

        $this->assertSame('room_change', $changeReq->type);
        $this->assertSame($deluxeRoom1->id, $changeReq->requested_data['room_id']);

        // Another booking takes Deluxe 1 before admin approves
        Booking::factory()->create([
            'room_id' => $deluxeRoom1->id,
            'status' => BookingStatus::Confirmed,
            'check_in' => $booking->check_in,
            'check_out' => $booking->check_out,
        ]);

        // Admin approves -> automatically falls back to Deluxe 2!
        $service->approveRequest($changeReq, $admin->id, 'Dipindah ke Deluxe 2');

        $booking->refresh();
        $changeReq->refresh();

        $this->assertSame('approved', $changeReq->status);
        $this->assertSame($deluxeRoom2->id, $booking->room_id);
        $this->assertSame('Deluxe 2', $booking->room_name_snapshot);
        $this->assertDatabaseHas('booking_status_histories', [
            'booking_id' => $booking->id,
            'reason' => 'Perubahan Tipe Kamar disetujui admin',
        ]);
    }

    public function test_unauthorized_user_and_non_confirmed_booking_are_blocked(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $otherUser = User::factory()->create(['email_verified_at' => now()]);
        $confirmed = $this->createConfirmedBookingForUser($owner);

        $this->actingAs($otherUser)->get(route('member.booking-changes.create', $confirmed))->assertForbidden();
        $this->actingAs($otherUser)->postJson(route('member.booking-changes.calculate', $confirmed), [
            'check_in' => today()->addDays(6)->format('Y-m-d'),
            'check_out' => today()->addDays(8)->format('Y-m-d'),
            'room_type_id' => $confirmed->room->room_type_id,
            'guest_count' => 2,
        ])->assertForbidden();

        $pendingBooking = Booking::factory()->create([
            'user_id' => $owner->id,
            'status' => BookingStatus::PendingPayment,
        ]);
        $this->actingAs($owner)->get(route('member.booking-changes.create', $pendingBooking))->assertForbidden();
    }

    public function test_cancellation_form_request_validates_required_bank_and_reason_fields(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $booking = $this->createConfirmedBookingForUser($owner);

        $this->actingAs($owner)
            ->post(route('member.booking-cancellations.store', $booking), [
                'bank_name' => '   ',
                'account_number' => '',
                'account_name' => '',
                'reason' => '',
            ])
            ->assertSessionHasErrors(['bank_name', 'account_number', 'account_name', 'reason']);
    }

    public function test_past_dated_confirmed_booking_cannot_submit_change_or_download_calendar(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $roomType = RoomType::factory()->create(['capacity' => 2, 'base_price' => 200000, 'is_active' => true]);
        $room = Room::factory()->create(['room_type_id' => $roomType->id]);

        $pastBooking = Booking::factory()->create([
            'user_id' => $owner->id,
            'room_id' => $room->id,
            'status' => BookingStatus::Confirmed,
            'check_in' => today()->subDays(10),
            'check_out' => today()->subDays(9),
            'nights' => 1,
            'guest_count' => 2,
        ]);

        // Detail page hides change & calendar actions and explains check-in has passed
        $this->actingAs($owner)
            ->get(route('member.bookings.show', $pastBooking))
            ->assertOk()
            ->assertDontSee('Ajukan Perubahan Jadwal')
            ->assertDontSee('Simpan ke Kalender')
            ->assertSee('Tanggal check-in pesanan ini sudah lewat');

        // Form page redirects back with error; POST store is rejected; calendar returns 404
        $this->actingAs($owner)
            ->get(route('member.booking-changes.create', $pastBooking))
            ->assertRedirect(route('member.bookings.show', $pastBooking))
            ->assertSessionHas('error');

        $this->actingAs($owner)
            ->post(route('member.booking-changes.store', $pastBooking), [
                'check_in' => today()->addDays(2)->format('Y-m-d'),
                'check_out' => today()->addDays(3)->format('Y-m-d'),
                'room_type_id' => $roomType->id,
                'guest_count' => 2,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->actingAs($owner)
            ->get(route('member.bookings.calendar', $pastBooking))
            ->assertNotFound();
    }
}

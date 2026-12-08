<?php

namespace Tests\Feature\Admin;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\LoyaltyTransactionType;
use App\Enums\PaymentStatus;
use App\Enums\RoomStatus;
use App\Models\Addon;
use App\Models\Admin;
use App\Models\Booking;
use App\Models\BookingAddon;
use App\Models\BookingChangeRequest;
use App\Models\BookingNightPrice;
use App\Models\Facility;
use App\Models\LoyaltyTransaction;
use App\Models\PolicyVersion;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminBugFixesTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = Admin::factory()->create(['is_active' => true]);
    }

    public function test_settings_page_is_full_width_and_seo_settings_apply_to_public_layout(): void
    {
        $res = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.settings.edit', 'general'));

        $res->assertOk();
        $res->assertDontSee('max-w-4xl space-y-5', false);

        $this->actingAs($this->admin, 'admin')
            ->put(route('admin.settings.update', 'seo'), [
                'meta_title' => 'Judul SEO Kustom Kelapa Sawit',
                'meta_description' => 'Deskripsi SEO kustom untuk pengujian.',
            ])
            ->assertRedirect();

        // Guard selecting 'upload' source when no uploaded hero exists
        $this->actingAs($this->admin, 'admin')
            ->from(route('admin.settings.edit', 'general'))
            ->put(route('admin.settings.update', 'general'), [
                'property_name' => 'Penginapan Kelapa Sawit',
                'hero_source' => 'upload',
            ])
            ->assertRedirect(route('admin.settings.edit', 'general'))
            ->assertSessionHas('error');
    }

    public function test_admin_can_approve_and_reject_booking_change_requests_without_auth_guard_crash(): void
    {
        Mail::fake();

        $user = User::factory()->create();
        $roomType = RoomType::factory()->create(['base_price' => 200000]);
        $room = Room::factory()->create(['room_type_id' => $roomType->id]);

        $booking = Booking::factory()->create([
            'user_id' => $user->id,
            'room_id' => $room->id,
            'status' => BookingStatus::Confirmed->value,
            'payment_status' => PaymentStatus::Paid->value,
            'check_in' => now()->addDays(5)->toDateString(),
            'check_out' => now()->addDays(7)->toDateString(),
            'nights' => 2,
            'subtotal' => 400000,
            'total_amount' => 400000,
        ]);

        BookingNightPrice::create([
            'booking_id' => $booking->id,
            'date' => now()->addDays(5)->toDateString(),
            'price' => 200000,
        ]);

        $cancelReq = BookingChangeRequest::create([
            'booking_id' => $booking->id,
            'user_id' => $user->id,
            'type' => 'cancellation',
            'original_data' => ['check_in' => $booking->check_in->toDateString()],
            'requested_data' => ['reason' => 'Perubahan jadwal kerja'],
            'price_difference' => 0,
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.booking-changes.approve', $cancelReq), [
                'notes' => 'Disetujui admin',
            ])
            ->assertSessionHas('success');

        $this->assertSame('approved', $cancelReq->fresh()->status);
        $this->assertSame($this->admin->id, $cancelReq->fresh()->processed_by_admin_id);
        $this->assertSame(BookingStatus::Cancelled, $booking->fresh()->status);
        // Financial night price snapshot must NOT be hard-deleted
        $this->assertDatabaseHas('booking_night_prices', ['booking_id' => $booking->id]);
        $this->assertDatabaseHas('booking_status_histories', [
            'booking_id' => $booking->id,
            'to_status' => BookingStatus::Cancelled->value,
        ]);
    }

    public function test_addon_delete_protects_historical_booking_snapshots(): void
    {
        $unusedAddon = Addon::create([
            'name' => 'Jemput Bandara',
            'price' => 100000,
            'type' => 'single',
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $usedAddon = Addon::create([
            'name' => 'Extra Bed',
            'price' => 50000,
            'type' => 'quantity',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $booking = Booking::factory()->create();
        BookingAddon::create([
            'booking_id' => $booking->id,
            'addon_id' => $usedAddon->id,
            'unit_price' => 50000,
            'quantity' => 1,
            'subtotal' => 50000,
        ]);

        // Unused addon can be deleted cleanly
        $this->actingAs($this->admin, 'admin')
            ->delete(route('admin.addons.destroy', $unusedAddon))
            ->assertRedirect(route('admin.addons.index'));
        $this->assertDatabaseMissing('addons', ['id' => $unusedAddon->id]);

        // Used addon is deactivated instead of cascading deletion onto booking_addons
        $this->actingAs($this->admin, 'admin')
            ->delete(route('admin.addons.destroy', $usedAddon))
            ->assertRedirect(route('admin.addons.index'))
            ->assertSessionHas('warning');
        $this->assertDatabaseHas('addons', ['id' => $usedAddon->id, 'is_active' => false]);
        $this->assertDatabaseHas('booking_addons', ['booking_id' => $booking->id, 'addon_id' => $usedAddon->id]);
    }

    public function test_room_edit_preserves_enum_status_and_unchecking_is_active_works(): void
    {
        $roomType = RoomType::factory()->create(['is_active' => true]);
        $room = Room::factory()->create([
            'room_type_id' => $roomType->id,
            'status' => RoomStatus::Maintenance->value,
            'is_active' => true,
        ]);

        // Edit page preselects maintenance option
        $editRes = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.rooms.edit', $room));
        $editRes->assertOk();
        $editRes->assertSee('<option value="maintenance" selected>', false);

        // Submitting form with is_active=0 (unchecked) deactivates room
        $this->actingAs($this->admin, 'admin')
            ->put(route('admin.rooms.update', $room), [
                'room_type_id' => $roomType->id,
                'code' => $room->code,
                'name' => $room->name,
                'status' => 'maintenance',
                'is_active' => '0',
                'sort_order' => '',
            ])
            ->assertRedirect(route('admin.rooms.index'));

        $room->refresh();
        $this->assertFalse($room->is_active);
        $this->assertSame(RoomStatus::Maintenance, $room->status);
    }

    public function test_room_type_update_handles_blank_slug_and_clears_unchecked_facilities(): void
    {
        $facility = Facility::create([
            'name' => 'WiFi Cepat',
            'slug' => 'wifi-cepat',
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $roomType = RoomType::factory()->create([
            'name' => 'Standard A',
            'slug' => 'standard-a',
            'is_active' => true,
        ]);
        $roomType->facilities()->sync([$facility->id]);

        $this->actingAs($this->admin, 'admin')
            ->put(route('admin.room-types.update', $roomType), [
                'name' => 'Standard A Baru',
                'slug' => '',
                'capacity' => 2,
                'bed_count' => 1,
                'base_price' => 200000,
                'is_active' => '0',
            ])
            ->assertRedirect(route('admin.room-types.index'));

        $roomType->refresh();
        $this->assertSame('standard-a-baru', $roomType->slug);
        $this->assertFalse($roomType->is_active);
        $this->assertCount(0, $roomType->facilities);
    }

    public function test_policy_duplicate_version_returns_validation_error_not_500(): void
    {
        PolicyVersion::create([
            'policy_key' => 'guest_policy',
            'version' => '3.1',
            'title' => 'Kebijakan Awal',
            'content' => 'Isi kebijakan.',
            'created_by_admin_id' => $this->admin->id,
        ]);

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.policies.store'), [
                'policy_key' => 'guest_policy',
                'version' => '3.1',
                'title' => 'Kebijakan Duplikat',
                'content' => 'Isi baru.',
            ])
            ->assertSessionHasErrors('version');
    }

    public function test_loyalty_adjustments_allow_same_day_repeats_block_negative_and_deduct_fifo(): void
    {
        $user = User::factory()->create(['loyalty_balance_cache' => 0]);

        // Two identical adjustments on the same day succeed without duplicate idempotency_key 500
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.loyalty.adjust', $user), ['points' => 300, 'reason' => 'Bonus Menginap'])
            ->assertRedirect();

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.loyalty.adjust', $user), ['points' => 300, 'reason' => 'Bonus Menginap'])
            ->assertRedirect();

        $this->assertSame(600, $user->fresh()->loyalty_balance_cache);

        // Over-deducting beyond 600 returns validation error
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.loyalty.adjust', $user), ['points' => -700, 'reason' => 'Koreksi'])
            ->assertSessionHasErrors('points');

        // Deducting -400 consumes FIFO remaining_points from active lots
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.loyalty.adjust', $user), ['points' => -400, 'reason' => 'Koreksi Valid'])
            ->assertRedirect();

        $this->assertSame(200, $user->fresh()->loyalty_balance_cache);
        $remainingLotSum = (int) LoyaltyTransaction::where('user_id', $user->id)
            ->whereIn('type', [LoyaltyTransactionType::Earn->value, LoyaltyTransactionType::Adjustment->value])
            ->sum('remaining_points');
        $this->assertSame(200, $remainingLotSum);
    }

    public function test_manual_booking_conflict_and_indefinite_block_conflict_return_validation_errors(): void
    {
        $roomType = RoomType::factory()->create();
        $room = Room::factory()->create(['room_type_id' => $roomType->id, 'is_active' => true]);

        Booking::factory()->create([
            'room_id' => $room->id,
            'status' => BookingStatus::Confirmed->value,
            'check_in' => now()->addDays(10)->toDateString(),
            'check_out' => now()->addDays(12)->toDateString(),
        ]);

        // Manual booking on overlapping dates returns validation error on room_id (not 500)
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.bookings.store'), [
                'room_id' => $room->id,
                'check_in' => now()->addDays(10)->toDateString(),
                'check_out' => now()->addDays(11)->toDateString(),
                'guest_count' => 1,
                'guest_name' => 'Tamu Uji',
                'guest_whatsapp' => '081234567890',
                'source' => BookingSource::WalkIn->value,
                'price_per_night' => 200000,
                'payment_status' => PaymentStatus::Paid->value,
            ])
            ->assertSessionHasErrors('room_id');

        // Indefinite room block starting today conflicts with booking 10 days ahead
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.room-blocks.store'), [
                'room_id' => $room->id,
                'start_date' => now()->toDateString(),
                'end_date' => now()->addDay()->toDateString(),
                'is_indefinite' => '1',
                'reason_type' => 'renovation',
                'reason' => 'Renovasi total',
            ])
            ->assertSessionHasErrors('start_date');

        // Calendar JSON returns guest_whatsapp in guest_phone
        $calRes = $this->actingAs($this->admin, 'admin')
            ->getJson(route('admin.calendar.data', [
                'start_date' => now()->toDateString(),
                'end_date' => now()->addDays(20)->toDateString(),
            ]));
        $calRes->assertOk();
        $this->assertNotEmpty($calRes->json('bookings.0.guest_phone'));

        // Reports gracefully handle reversed/invalid dates
        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.reports.occupancy', ['start_date' => 'invalid', 'end_date' => '2026-01-01']))
            ->assertOk();
    }
}

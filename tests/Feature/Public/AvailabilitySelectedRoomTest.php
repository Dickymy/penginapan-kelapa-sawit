<?php

namespace Tests\Feature\Public;

use App\Enums\BookingStatus;
use App\Models\Addon;
use App\Models\Booking;
use App\Models\PolicyVersion;
use App\Models\Room;
use App\Models\RoomType;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AvailabilitySelectedRoomTest extends TestCase
{
    use RefreshDatabase;

    private function makeType(string $name, string $slug, int $capacity, int $sort): RoomType
    {
        $type = RoomType::create([
            'name' => $name,
            'slug' => $slug,
            'capacity' => $capacity,
            'bed_count' => 1,
            'base_price' => 200000,
            'is_active' => true,
            'sort_order' => $sort,
        ]);

        Room::create([
            'room_type_id' => $type->id,
            'code' => strtoupper($slug) . '-01',
            'name' => $name . ' 01',
            'status' => 'active',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        return $type;
    }

    private function search(array $extra = [])
    {
        return $this->get(route('availability.search', array_merge([
            'check_in' => now()->addDay()->toDateString(),
            'check_out' => now()->addDays(2)->toDateString(),
            'guest_count' => 2,
        ], $extra)));
    }

    public function test_selected_room_type_is_listed_first_and_highlighted(): void
    {
        $this->makeType('King Bed', 'king-bed', 3, 1);
        $this->makeType('Twin Bed', 'twin-bed', 2, 2);

        $res = $this->search(['room_type' => 'twin-bed']);

        $res->assertOk();
        $res->assertSee('Kamar yang Anda pilih');
        $res->assertSee('Twin Bed tersedia!');
        $res->assertSee('Pilihan Kamar Lainnya');
        $res->assertSeeInOrder(['Kamar yang Anda pilih', 'Twin Bed', 'Pilihan Kamar Lainnya', 'King Bed']);
    }

    public function test_selected_room_type_still_shown_when_guest_count_exceeds_capacity(): void
    {
        $this->makeType('Twin Bed', 'twin-bed', 2, 1);

        $res = $this->search(['room_type' => 'twin-bed', 'guest_count' => 3]);

        $res->assertOk();
        $res->assertSee('Kamar yang Anda pilih');
    }

    public function test_search_without_selected_room_has_no_highlight(): void
    {
        $this->makeType('Twin Bed', 'twin-bed', 2, 1);

        $res = $this->search();

        $res->assertOk();
        $res->assertDontSee('Kamar yang Anda pilih');
        $res->assertDontSee('Pilihan Kamar Lainnya');
    }

    public function test_homepage_search_exceeding_all_room_capacities_shows_rooms_with_extra_bed_recommendation(): void
    {
        $this->makeType('Twin Bed', 'twin-bed', 2, 1);
        $this->makeType('King Bed', 'king-bed', 3, 2);

        Addon::create([
            'name' => 'Extra beds ( 1 Kasur )',
            'description' => 'Tambahan Kasur',
            'type' => 'single',
            'price' => 30000,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $res = $this->search(['guest_count' => 4]);

        $res->assertOk();
        $res->assertDontSee('Kamar tidak tersedia untuk tanggal tersebut');
        $res->assertSee('Rekomendasi Extra Bed untuk 4 Tamu');
        $res->assertSee('Rp30.000');
        $res->assertSeeInOrder(['King Bed', 'Twin Bed']);
        $res->assertSee('Rekomendasi Extra Bed');
    }

    public function test_search_marks_rooms_unavailable_only_when_booked_for_dates(): void
    {
        $type = $this->makeType('Twin Bed', 'twin-bed', 2, 1);
        $room = Room::where('room_type_id', $type->id)->firstOrFail();

        $checkIn = now()->addDays(5)->toDateString();
        $checkOut = now()->addDays(6)->toDateString();

        Booking::create([
            'booking_code' => 'BKG-202612-0001',
            'room_id' => $room->id,
            'status' => BookingStatus::Confirmed->value,
            'payment_status' => 'paid',
            'source' => 'website',
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'nights' => 1,
            'guest_count' => 2,
            'guest_name' => 'Tamu Terdaftar',
            'guest_whatsapp' => '6281234567890',
            'room_type_name_snapshot' => 'Twin Bed',
            'room_name_snapshot' => $room->name,
            'price_per_night_snapshot' => 200000,
            'subtotal' => 200000,
            'total_amount' => 200000,
        ]);

        $res = $this->search([
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'guest_count' => 4,
        ]);

        $res->assertOk();
        $res->assertSee('Semua kamar sudah terisi pada tanggal tersebut');
        $res->assertSee('Penuh');
        $res->assertDontSee('Rekomendasi Extra Bed untuk 4 Tamu');
    }

    public function test_checkout_and_booking_succeed_when_guest_count_exceeds_capacity_with_extra_bed(): void
    {
        $type = $this->makeType('Twin Bed', 'twin-bed', 2, 1);
        $extraBed = Addon::create([
            'name' => 'Extra beds ( 1 Kasur )',
            'description' => 'Tambahan Kasur',
            'type' => 'single',
            'price' => 30000,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        PolicyVersion::create([
            'policy_key' => 'guest_policy',
            'version' => '2026-12-v1',
            'title' => 'Kebijakan Tamu',
            'content' => 'Isi kebijakan.',
            'is_current' => true,
            'published_at' => now(),
        ]);

        $checkIn = now()->addDays(3)->toDateString();
        $checkOut = now()->addDays(4)->toDateString();

        $checkoutRes = $this->get(route('booking.checkout', [
            'room_type_id' => $type->id,
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'guest_count' => 4,
        ]));

        $checkoutRes->assertOk();
        $checkoutRes->assertSee('Rekomendasi Penambahan Kasur (Extra Bed)');
        $checkoutRes->assertSee('Disarankan');
        $checkoutRes->assertSee('4 Tamu');

        $result = app(BookingService::class)->createGuestBooking([
            'room_type_id' => $type->id,
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'guest_count' => 4,
            'guest_name' => 'Keluarga Budi',
            'guest_email' => 'budi@example.com',
            'guest_whatsapp' => '081234567890',
            'idempotency_key' => 'extra-bed-key-001',
            'addons' => [
                ['addon_id' => $extraBed->id, 'quantity' => 1],
            ],
        ]);

        $booking = $result['booking'];
        $this->assertEquals(4, $booking->guest_count);
        $this->assertEquals(230000, $booking->total_amount);
    }
}

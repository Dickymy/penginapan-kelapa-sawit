<?php

namespace Tests\Feature\Public;

use App\Enums\RoomStatus;
use App\Mail\CheckinReminderMail;
use App\Mail\PaymentSuccessMail;
use App\Models\Admin;
use App\Models\Booking;
use App\Models\Faq;
use App\Models\PolicyVersion;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Setting;
use App\Support\ArrivalTimeSlots;
use App\Support\BookingCalendarIcs;
use App\Support\PolicyFormatter;
use App\Support\StayTimes;
use Database\Seeders\SimplifiedPolicySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SimplifiedPolicyAndStayTimesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_stay_times_prioritizes_setting_over_config(): void
    {
        config([
            'booking.check_in_time' => '14:00',
            'booking.check_out_time' => '12:00',
        ]);

        // Without DB setting, falls back to config
        $this->assertSame('14:00', StayTimes::checkInTime());
        $this->assertFalse(StayTimes::isCheckInFlexible());
        $this->assertSame('12:00', StayTimes::checkOutTime());

        // Setting empty string explicitly marks check-in as flexible even if config has 14:00
        Setting::set('booking', 'check_in_time', '', null, 'time', true);
        Setting::set('booking', 'check_out_time', '13:00', null, 'time', true);

        $this->assertNull(StayTimes::checkInTime());
        $this->assertTrue(StayTimes::isCheckInFlexible());
        $this->assertSame('Fleksibel', StayTimes::checkInLabel());
        $this->assertSame('13:00', StayTimes::checkOutTime());
        $this->assertSame('Maks. 13:00 WITA', StayTimes::checkOutLabel());

        // Admin setting a fixed time overrides empty config
        config(['booking.check_in_time' => '']);
        Setting::set('booking', 'check_in_time', '11:00', null, 'time', true);

        $this->assertSame('11:00', StayTimes::checkInTime());
        $this->assertSame('Mulai 11:00 WITA', StayTimes::checkInLabel());
    }

    public function test_policy_formatter_parses_default_v4_template(): void
    {
        $sections = PolicyFormatter::parse(PolicyFormatter::defaultTemplate());

        $this->assertCount(4, $sections);
        $this->assertSame(
            ['Jam Menginap', 'Aturan Selama Menginap', 'Pembatalan', 'Data Anda'],
            array_column($sections, 'title')
        );

        foreach ($sections as $section) {
            $this->assertNotEmpty($section['items']);
            $this->assertSame('bullet', $section['items'][0]['type']);
        }
    }

    public function test_policy_page_displays_simple_copy_and_1300_without_ktp_or_old_times(): void
    {
        $this->seed(SimplifiedPolicySeeder::class);

        $response = $this->get(route('policy'));

        $response->assertOk();
        $response->assertSee('Aturan Menginap');
        $response->assertSee('Fleksibel');
        $response->assertSee('13.00 WITA');
        $response->assertSee('Tidak perlu menunjukkan identitas saat check-in.');
        $response->assertDontSee('KTP');
        $response->assertDontSee('14:00');
        $response->assertDontSee('12:00');
        $response->assertDontSee('Pengantar Tata Tertib');
        $response->assertDontSee('Jadwal &amp; Kedatangan', false);
        $response->assertDontSee('Perlindungan Data');
    }

    public function test_arrival_time_slots_include_times_before_1400(): void
    {
        $slots = ArrivalTimeSlots::generate();

        $this->assertArrayHasKey('06:00', $slots);
        $this->assertArrayHasKey('09:30', $slots);
        $this->assertArrayHasKey('12:00', $slots);
        $this->assertArrayHasKey('23:30', $slots);
        $this->assertArrayHasKey('unknown', $slots);
    }

    public function test_checkout_page_shows_flexible_checkin_1300_checkout_and_no_ktp_placeholder(): void
    {
        $this->seed(SimplifiedPolicySeeder::class);

        $roomType = RoomType::create([
            'name' => 'Standar',
            'slug' => 'standar',
            'capacity' => 2,
            'bed_count' => 1,
            'base_price' => 200000,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        Room::create([
            'room_type_id' => $roomType->id,
            'code' => '101',
            'name' => 'Kamar 101',
            'status' => RoomStatus::Active,
            'is_active' => true,
        ]);

        $checkIn = now()->addDays(2)->format('Y-m-d');
        $checkOut = now()->addDays(3)->format('Y-m-d');

        $response = $this->get(route('booking.checkout', [
            'room_type_id' => $roomType->id,
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'guest_count' => 1,
        ]));

        $response->assertOk();
        $response->assertSee('Fleksibel');
        $response->assertSee('Maks. 13:00 WITA');
        $response->assertSee('check-in fleksibel');
        $response->assertDontSee('Mulai 14:00');
        $response->assertDontSee('Maks. 12:00');
        $response->assertDontSee('sesuai KTP');
    }

    public function test_emails_and_calendar_ics_use_flexible_checkin_and_1300_checkout(): void
    {
        $this->seed(SimplifiedPolicySeeder::class);

        $roomType = RoomType::create([
            'name' => 'Standar',
            'slug' => 'standar',
            'capacity' => 2,
            'bed_count' => 1,
            'base_price' => 200000,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $room = Room::create([
            'room_type_id' => $roomType->id,
            'code' => '101',
            'name' => 'Kamar 101',
            'status' => RoomStatus::Active,
            'is_active' => true,
        ]);

        $booking = Booking::factory()->create([
            'room_id' => $room->id,
            'room_type_name_snapshot' => 'Standar',
            'room_name_snapshot' => 'Kamar 101',
            'arrival_estimate' => '10:00',
        ]);

        $reminderMail = new CheckinReminderMail($booking);
        $this->assertStringNotContainsString('mulai 14:00', $reminderMail->envelope()->subject);
        $reminderHtml = $reminderMail->render();
        $this->assertStringContainsString('fleksibel', $reminderHtml);
        $this->assertStringContainsString('maks. 13:00 WITA', $reminderHtml);
        $this->assertStringNotContainsString('mulai 14:00', $reminderHtml);
        $this->assertStringNotContainsString('sebelum 12:00', $reminderHtml);

        $paymentMail = new PaymentSuccessMail($booking);
        $paymentHtml = $paymentMail->render();
        $this->assertStringContainsString('fleksibel', $paymentHtml);
        $this->assertStringContainsString('maks. 13:00 WITA', $paymentHtml);
        $this->assertStringNotContainsString('mulai 14:00', $paymentHtml);
        $this->assertStringNotContainsString('sebelum 12:00', $paymentHtml);

        $ics = BookingCalendarIcs::generate($booking);
        $this->assertStringContainsString('T100000', $ics);
        $this->assertStringContainsString('T130000', $ics);
        $this->assertStringContainsString('Check-in fleksibel', $ics);
        $this->assertStringContainsString('Check-out maks. 13:00 WITA', $ics);
    }

    public function test_simplified_policy_seeder_is_idempotent_and_preserves_previous_versions(): void
    {
        PolicyVersion::create([
            'policy_key' => 'guest_policy',
            'version' => '3.0',
            'title' => 'Versi Lama',
            'content' => 'Isi lama',
            'is_current' => true,
            'published_at' => now()->subMonth(),
        ]);

        Faq::create([
            'question' => 'Jam berapa waktu check-in dan check-out?',
            'answer' => 'Mulai 14:00 WIB dan check-out 12:00 WIB.',
            'category' => 'Pemesanan',
            'sort_order' => 1,
        ]);

        $this->seed(SimplifiedPolicySeeder::class);
        $this->seed(SimplifiedPolicySeeder::class);

        $this->assertSame(2, PolicyVersion::where('policy_key', 'guest_policy')->count());
        $this->assertFalse(PolicyVersion::where('version', '3.0')->first()->is_current);
        $this->assertTrue(PolicyVersion::where('version', '4.0')->first()->is_current);

        $faq = Faq::where('question', 'Jam berapa waktu check-in dan check-out?')->first();
        $this->assertStringContainsString('13.00 WITA', $faq->answer);
        $this->assertStringNotContainsString('14:00', $faq->answer);
    }

    public function test_admin_can_save_empty_checkin_time_for_flexible_and_rejects_invalid_format(): void
    {
        $admin = Admin::create([
            'name' => 'Admin Test',
            'email' => 'admin@example.test',
            'password' => bcrypt('StrongPass!123'),
        ]);

        // Unauthenticated cannot update
        $this->put(route('admin.settings.update', 'booking'), [
            'check_in_time' => '',
            'check_out_time' => '13:00',
        ])->assertRedirect(route('admin.login'));

        // Authenticated can clear check_in_time and set 13:00 check_out_time
        $this->actingAs($admin, 'admin')
            ->put(route('admin.settings.update', 'booking'), [
                'check_in_time' => '',
                'check_out_time' => '13:00',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertNull(StayTimes::checkInTime());
        $this->assertSame('13:00', StayTimes::checkOutTime());

        // Invalid time format fails validation
        $this->actingAs($admin, 'admin')
            ->put(route('admin.settings.update', 'booking'), [
                'check_in_time' => '25:99',
                'check_out_time' => 'jam satu',
            ])
            ->assertSessionHasErrors(['check_in_time', 'check_out_time']);
    }
}

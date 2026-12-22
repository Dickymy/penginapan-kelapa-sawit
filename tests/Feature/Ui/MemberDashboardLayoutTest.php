<?php

namespace Tests\Feature\Ui;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\LoyaltyTransactionType;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\BookingChangeRequest;
use App\Models\BookingStatusHistory;
use App\Models\LoyaltyTransaction;
use App\Models\Payment;
use App\Models\Room;
use App\Models\RoomImage;
use App\Models\RoomType;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberDashboardLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_uses_full_brand_name_and_fixed_top_tab_navigation(): void
    {
        $user = User::factory()->create([
            'name' => 'Budi Santoso',
            'email_verified_at' => now(),
            'whatsapp' => '6281234567890',
        ]);

        $response = $this->actingAs($user)->get(route('member.dashboard'));

        $response->assertOk();
        $response->assertSee('Penginapan Kelapa Sawit');
        $response->assertDontSee('>Kelapa Sawit<', false);
        $response->assertSee('grid-cols-4', false);
        $response->assertSee('Halo, Budi');
        $response->assertSee('Navigasi area member');
        $response->assertSee('Buka menu akun');
        $response->assertSee('Klaim Booking');
        $response->assertSee('Keluar dari Akun');
        $response->assertDontSee('Navigasi utama mobile');
    }

    public function test_bookings_index_uses_fixed_three_column_filter_without_horizontal_scroll(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'whatsapp' => '6281234567890',
        ]);

        $booking = Booking::factory()->create([
            'user_id' => $user->id,
            'status' => BookingStatus::Confirmed,
            'room_type_name_snapshot' => 'Deluxe Kebun',
        ]);

        $response = $this->actingAs($user)->get(route('member.bookings.index'));

        $response->assertOk();
        $response->assertSee('Booking Saya');
        $response->assertSee('grid-cols-3', false);
        $response->assertSee('Aktif');
        $response->assertSee('Selesai');
        $response->assertSee('Batal');
        $response->assertSee($booking->booking_code);
        $response->assertDontSee('overflow-x-auto', false);
        $response->assertDontSee('Riwayat Perjalanan');
    }

    public function test_dashboard_renders_all_booking_priority_sections_and_whatsapp_onboarding(): void
    {
        $user = User::factory()->create([
            'name' => 'Siti Rahma',
            'email_verified_at' => now(),
            'whatsapp' => null,
            'loyalty_balance_cache' => 250,
        ]);

        $pending = Booking::factory()->create([
            'user_id' => $user->id,
            'status' => BookingStatus::PendingPayment,
            'payment_expires_at' => now()->addMinutes(25),
            'room_type_name_snapshot' => 'Deluxe Kebun',
        ]);

        $checkedIn = Booking::factory()->create([
            'user_id' => $user->id,
            'status' => BookingStatus::CheckedIn,
            'room_type_name_snapshot' => 'Superior Teras',
        ]);

        $upcoming = Booking::factory()->create([
            'user_id' => $user->id,
            'status' => BookingStatus::Confirmed,
            'check_in' => today()->addDays(5),
            'check_out' => today()->addDays(7),
            'room_type_name_snapshot' => 'Family Suite',
        ]);

        $reviewable = Booking::factory()->create([
            'user_id' => $user->id,
            'status' => BookingStatus::Completed,
            'check_in' => today()->subDays(5),
            'check_out' => today()->subDays(3),
            'room_type_name_snapshot' => 'Standard Twin',
        ]);

        $response = $this->actingAs($user)->get(route('member.dashboard'));

        $response->assertOk();
        $response->assertSee('Lengkapi nomor WhatsApp');
        $response->assertSee('Tambahkan');
        $response->assertSee(route('member.profile.whatsapp'), false);
        $response->assertDontSee('name="whatsapp"', false);
        $response->assertSee('Menunggu Pembayaran');
        $response->assertSee($pending->booking_code);
        $response->assertSee('Sedang Menginap');
        $response->assertSee($checkedIn->booking_code);
        $response->assertSee('Booking Akan Datang');
        $response->assertSee($upcoming->booking_code);
        $response->assertSee('Menunggu Ulasan');
        $response->assertSee($reviewable->room_type_name_snapshot);
        $response->assertSee('250');
    }

    public function test_all_member_pages_render_cleanly(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'whatsapp' => '6281234567890',
        ]);

        $confirmed = Booking::factory()->create([
            'user_id' => $user->id,
            'status' => BookingStatus::Confirmed,
            'check_in' => today()->addDays(5),
            'check_out' => today()->addDays(7),
        ]);

        $completed = Booking::factory()->create([
            'user_id' => $user->id,
            'status' => BookingStatus::Completed,
            'check_in' => today()->subDays(5),
            'check_out' => today()->subDays(3),
        ]);

        $this->actingAs($user)->get(route('member.dashboard'))->assertOk();
        $this->actingAs($user)->get(route('member.bookings.index'))->assertOk();
        $this->actingAs($user)->get(route('member.bookings.index', ['tab' => 'completed']))->assertOk();
        $this->actingAs($user)->get(route('member.bookings.index', ['tab' => 'cancelled']))->assertOk();
        $this->actingAs($user)->get(route('member.bookings.show', $confirmed))->assertOk();
        $this->actingAs($user)->get(route('member.booking-changes.create', $confirmed))->assertOk();
        $this->actingAs($user)->get(route('member.booking-cancellations.create', $confirmed))->assertOk();
        $this->actingAs($user)->get(route('member.reviews.create', $completed))->assertOk();
        $this->actingAs($user)->get(route('member.points.index'))->assertOk();
        $this->actingAs($user)->get(route('member.profile.edit'))->assertOk();
        $this->actingAs($user)->get(route('member.profile.whatsapp'))->assertOk();
        $this->actingAs($user)->get(route('member.claim.index'))->assertOk();
    }

    public function test_points_page_supports_filtering_and_compact_pagination(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'whatsapp' => '6281234567890',
            'loyalty_balance_cache' => 800,
        ]);

        for ($i = 1; $i <= 10; $i++) {
            $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            LoyaltyTransaction::create([
                'user_id' => $user->id,
                'type' => LoyaltyTransactionType::Earn,
                'points' => 100,
                'balance_after' => $i * 100,
                'remaining_points' => 100,
                'description' => "Perolehan menginap #{$num}",
                'idempotency_key' => "test:earn:{$user->id}:{$i}",
                'created_at' => now()->subDays(15 - $i),
            ]);
        }

        for ($j = 1; $j <= 2; $j++) {
            LoyaltyTransaction::create([
                'user_id' => $user->id,
                'type' => LoyaltyTransactionType::Redeem,
                'points' => -100,
                'balance_after' => 1000 - ($j * 100),
                'remaining_points' => 0,
                'description' => "Penukaran booking #{$j}",
                'idempotency_key' => "test:redeem:{$user->id}:{$j}",
                'created_at' => now()->subDays(3 - $j),
            ]);
        }

        // Default page shows 8 of 12 transactions
        $response = $this->actingAs($user)->get(route('member.points.index'));
        $response->assertOk();
        $response->assertSee('Semua');
        $response->assertSee('Masuk');
        $response->assertSee('Terpakai');
        $response->assertSee('Menampilkan 1–8 dari 12 transaksi');
        $response->assertSee('Penukaran booking #2');
        $response->assertDontSee('Perolehan menginap #01');

        // Page 2 shows the oldest 4 transactions
        $page2 = $this->actingAs($user)->get(route('member.points.index', ['page' => 2]));
        $page2->assertOk();
        $page2->assertSee('Menampilkan 9–12 dari 12 transaksi');
        $page2->assertSee('Perolehan menginap #01');

        // Filter "out" shows only redeemed transactions (2 items, no extra pagination)
        $outResponse = $this->actingAs($user)->get(route('member.points.index', ['filter' => 'out']));
        $outResponse->assertOk();
        $outResponse->assertSee('Penukaran booking #2');
        $outResponse->assertDontSee('Perolehan menginap #10');
        $outResponse->assertDontSee('Navigasi halaman');
    }

    public function test_bookings_page_paginates_six_per_page_and_shows_search_when_needed(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'whatsapp' => '6281234567890',
        ]);

        // 2 active bookings -> search stays hidden so UI stays clean
        Booking::factory()->count(2)->create([
            'user_id' => $user->id,
            'status' => BookingStatus::Confirmed,
        ]);

        // 7 completed bookings -> paginates 6 per page & reveals lightweight search
        Booking::factory()->count(6)->create([
            'user_id' => $user->id,
            'status' => BookingStatus::Completed,
            'room_type_name_snapshot' => 'Deluxe Kebun',
        ]);

        $special = Booking::factory()->create([
            'user_id' => $user->id,
            'status' => BookingStatus::Completed,
            'room_type_name_snapshot' => 'Paviliun Sawit Khusus',
        ]);

        $activeResponse = $this->actingAs($user)->get(route('member.bookings.index', ['tab' => 'active']));
        $activeResponse->assertOk();
        $activeResponse->assertDontSee('id="booking-search"', false);

        $completedResponse = $this->actingAs($user)->get(route('member.bookings.index', ['tab' => 'completed']));
        $completedResponse->assertOk();
        $completedResponse->assertSee('id="booking-search"', false);
        $completedResponse->assertSee('Menampilkan 1–6 dari 7 booking');

        $searchResponse = $this->actingAs($user)->get(route('member.bookings.index', [
            'tab' => 'completed',
            'q' => 'Paviliun Sawit Khusus',
        ]));
        $searchResponse->assertOk();
        $searchResponse->assertSee($special->booking_code);
        $searchResponse->assertDontSee('Deluxe Kebun');
    }

    public function test_booking_detail_shows_live_countdown_sticky_bar_collapsibles_and_point_estimate(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'whatsapp' => '6281234567890',
        ]);

        $pending = Booking::factory()->create([
            'user_id' => $user->id,
            'status' => BookingStatus::PendingPayment,
            'source' => BookingSource::Website,
            'payment_expires_at' => now()->addMinutes(20),
            'subtotal' => 300000,
            'total_amount' => 300000,
            'eligible_loyalty_amount' => 300000,
        ]);

        BookingStatusHistory::create([
            'booking_id' => $pending->id,
            'from_status' => null,
            'to_status' => BookingStatus::PendingPayment->value,
            'reason' => 'Booking dibuat',
            'actor_type' => 'user',
            'actor_id' => $user->id,
            'created_at' => now(),
        ]);

        $response = $this->actingAs($user)->get(route('member.bookings.show', $pending));

        $response->assertOk();
        $response->assertSee('deadlineMs', false);
        $response->assertSee('pb-24 sm:pb-0', false);
        $response->assertSee('Bayar Sekarang');
        $response->assertSee('Lihat rincian biaya');
        $response->assertDontSee('class="hidden lg:block px-4 py-4', false);
        $response->assertSee('Riwayat Status');
        $response->assertSee('Menunggu Pembayaran');
        $response->assertDontSee('Pending Payment');
        $response->assertSee('Estimasi poin');
        $response->assertSee('+15.000 poin');

        // Confirmed booking should NOT render the pending sticky bottom bar
        $confirmed = Booking::factory()->create([
            'user_id' => $user->id,
            'status' => BookingStatus::Confirmed,
            'source' => BookingSource::Website,
            'eligible_loyalty_amount' => 250000,
        ]);

        $confirmedResponse = $this->actingAs($user)->get(route('member.bookings.show', $confirmed));
        $confirmedResponse->assertOk();
        $confirmedResponse->assertDontSee('pb-24 sm:pb-0', false);
        $confirmedResponse->assertSee('+12.500 poin');
    }

    public function test_checkout_displays_informative_point_estimate(): void
    {
        $roomType = RoomType::factory()->create([
            'base_price' => 150000,
            'capacity' => 2,
            'is_active' => true,
        ]);
        Room::factory()->create([
            'room_type_id' => $roomType->id,
        ]);

        $params = [
            'room_type_id' => $roomType->id,
            'check_in' => today()->addDays(2)->format('Y-m-d'),
            'check_out' => today()->addDays(4)->format('Y-m-d'),
            'guest_count' => 2,
        ];

        $this->get(route('booking.checkout', $params))
            ->assertOk()
            ->assertSee('Estimasi poin member')
            ->assertSee('15.000');

        $user = User::factory()->create([
            'email_verified_at' => now(),
            'whatsapp' => '6281234567890',
        ]);

        $this->actingAs($user)
            ->get(route('booking.checkout', $params))
            ->assertOk()
            ->assertSee('Estimasi poin didapat')
            ->assertSee('15.000');
    }

    public function test_bookings_page_surfaces_claimable_guest_bookings_and_nav_badges(): void
    {
        $user = User::factory()->create([
            'email' => 'tamu.klaim@example.com',
            'email_verified_at' => now(),
            'whatsapp' => null,
        ]);

        Booking::factory()->create([
            'user_id' => null,
            'guest_email' => 'tamu.klaim@example.com',
            'status' => BookingStatus::Confirmed,
        ]);

        $response = $this->actingAs($user)->get(route('member.bookings.index'));

        $response->assertOk();
        $response->assertSee('1 booking tamu bisa diklaim');
        $response->assertSee(route('member.claim.index'), false);
        $response->assertSee('Ada booking yang perlu diperhatikan');
        $response->assertSee('Profil belum lengkap');

        // Clean member (with WhatsApp, no pending, no claimable) sees no noisy badges
        $cleanUser = User::factory()->create([
            'email' => 'bersih@example.com',
            'email_verified_at' => now(),
            'whatsapp' => '6281234567890',
        ]);

        $cleanResponse = $this->actingAs($cleanUser)->get(route('member.bookings.index'));

        $cleanResponse->assertOk();
        $cleanResponse->assertDontSee('booking tamu bisa diklaim');
        $cleanResponse->assertDontSee('Ada booking yang perlu diperhatikan');
        $cleanResponse->assertDontSee('Profil belum lengkap');
    }

    public function test_dashboard_shows_next_step_card_and_account_checklist_progression(): void
    {
        // Step 1/3: verified email only (no WhatsApp, no password)
        $googleUser = User::factory()->create([
            'email_verified_at' => now(),
            'whatsapp' => null,
            'password' => null,
        ]);

        $upcoming = Booking::factory()->create([
            'user_id' => $googleUser->id,
            'status' => BookingStatus::Confirmed,
            'check_in' => today()->addDay(),
            'check_out' => today()->addDays(3),
            'room_type_name_snapshot' => 'Deluxe Kebun',
        ]);

        $res1 = $this->actingAs($googleUser)->get(route('member.dashboard'));
        $res1->assertOk();
        $res1->assertSee('Lengkapi nomor WhatsApp');
        $res1->assertSee('Kelengkapan akun 1 dari 3');
        $res1->assertSee('Jadwal check-in besok');
        $res1->assertSee($upcoming->booking_code);
        // Featured booking appears once in Next Step card, not duplicated below
        $this->assertSame(1, substr_count($res1->getContent(), $upcoming->booking_code));

        // Step 2/3: WhatsApp filled, still no local password
        $googleUser->update(['whatsapp' => '6281234567890']);
        $res2 = $this->actingAs($googleUser->fresh())->get(route('member.dashboard'));
        $res2->assertOk();
        $res2->assertSee('Buat kata sandi cadangan');
        $res2->assertSee('Kelengkapan akun 2 dari 3');
        $res2->assertSee(route('member.profile.security'), false);

        // Step 3/3: password set -> checklist disappears
        $googleUser->forceFill(['password' => bcrypt('SandiAman123!')])->save();
        $res3 = $this->actingAs($googleUser->fresh())->get(route('member.dashboard'));
        $res3->assertOk();
        $res3->assertDontSee('Kelengkapan akun');
    }

    public function test_active_bookings_tab_groups_by_priority(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'whatsapp' => '6281234567890',
        ]);

        Booking::factory()->create([
            'user_id' => $user->id,
            'status' => BookingStatus::Confirmed,
            'check_in' => today()->addDays(4),
            'check_out' => today()->addDays(6),
        ]);
        Booking::factory()->create([
            'user_id' => $user->id,
            'status' => BookingStatus::CheckedIn,
        ]);
        Booking::factory()->create([
            'user_id' => $user->id,
            'status' => BookingStatus::PendingPayment,
            'payment_expires_at' => now()->addMinutes(20),
        ]);

        $response = $this->actingAs($user)->get(route('member.bookings.index', ['tab' => 'active']));

        $response->assertOk();
        $response->assertSeeInOrder(['Perlu Dibayar', 'Sedang Menginap', 'Akan Datang']);
    }

    public function test_booking_detail_renders_vertical_status_timeline(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'whatsapp' => '6281234567890',
        ]);

        $confirmed = Booking::factory()->create([
            'user_id' => $user->id,
            'status' => BookingStatus::Confirmed,
        ]);

        $this->actingAs($user)
            ->get(route('member.bookings.show', $confirmed))
            ->assertOk()
            ->assertSee('Progres Pesanan')
            ->assertSeeInOrder(['Dipesan', 'Dibayar', 'Check-in', 'Check-out &amp; Selesai'], false);

        $cancelled = Booking::factory()->create([
            'user_id' => $user->id,
            'status' => BookingStatus::Cancelled,
            'cancellation_reason' => 'Berubah rencana',
        ]);

        $this->actingAs($user)
            ->get(route('member.bookings.show', $cancelled))
            ->assertOk()
            ->assertSee('Progres Pesanan')
            ->assertSee('Booking dibatalkan')
            ->assertSee('Berubah rencana');
    }

    public function test_points_page_shows_min_redeem_progress_and_expiring_lots(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'whatsapp' => '6281234567890',
            'loyalty_balance_cache' => 3000,
        ]);

        LoyaltyTransaction::create([
            'user_id' => $user->id,
            'type' => LoyaltyTransactionType::Earn,
            'points' => 3000,
            'balance_after' => 3000,
            'remaining_points' => 3000,
            'description' => 'Poin dari menginap',
            'expires_at' => now()->addDays(25),
            'idempotency_key' => "test:lot:{$user->id}:1",
        ]);

        $response = $this->actingAs($user)->get(route('member.points.index'));

        $response->assertOk();
        $response->assertSee('3.000 dari 5.000 poin untuk mulai ditukar');
        $response->assertSee('Kurang 2.000 poin');
        $response->assertSee('Masa Berlaku Poin');
        $response->assertSee('3.000 poin');
        $response->assertSee('hari lagi');
    }

    public function test_booking_cards_render_room_thumbnail_when_uploaded_and_clean_fallback_otherwise(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'whatsapp' => '6281234567890',
        ]);

        $typeWithPhoto = RoomType::factory()->create(['name' => 'Deluxe Kebun']);
        $roomWithPhoto = Room::factory()->create(['room_type_id' => $typeWithPhoto->id]);
        RoomImage::create([
            'room_type_id' => $typeWithPhoto->id,
            'path' => 'room-images/deluxe-kebun.webp',
            'thumb_path' => 'room-images/deluxe-kebun-thumb.webp',
            'is_cover' => true,
            'sort_order' => 1,
        ]);

        $typeWithoutPhoto = RoomType::factory()->create(['name' => 'Standard Teras']);
        $roomWithoutPhoto = Room::factory()->create(['room_type_id' => $typeWithoutPhoto->id]);

        Booking::factory()->create([
            'user_id' => $user->id,
            'room_id' => $roomWithPhoto->id,
            'status' => BookingStatus::Confirmed,
            'room_type_name_snapshot' => 'Deluxe Kebun',
        ]);

        Booking::factory()->create([
            'user_id' => $user->id,
            'room_id' => $roomWithoutPhoto->id,
            'status' => BookingStatus::Confirmed,
            'room_type_name_snapshot' => 'Standard Teras',
        ]);

        $response = $this->actingAs($user)->get(route('member.bookings.index', ['tab' => 'active']));

        $response->assertOk();
        $response->assertSee('deluxe-kebun-thumb.webp', false);
        $response->assertSee('Standard Teras');
    }

    public function test_booking_detail_supports_ics_calendar_download_and_contextual_whatsapp_help(): void
    {
        Setting::set('contact', 'whatsapp', '081234567890');

        $owner = User::factory()->create([
            'email_verified_at' => now(),
            'whatsapp' => '6281111111111',
        ]);
        $otherUser = User::factory()->create([
            'email_verified_at' => now(),
            'whatsapp' => '6282222222222',
        ]);

        $confirmed = Booking::factory()->create([
            'user_id' => $owner->id,
            'status' => BookingStatus::Confirmed,
            'room_type_name_snapshot' => 'Deluxe Kebun',
        ]);

        $cancelled = Booking::factory()->create([
            'user_id' => $owner->id,
            'status' => BookingStatus::Cancelled,
        ]);

        $detail = $this->actingAs($owner)->get(route('member.bookings.show', $confirmed));
        $detail->assertOk();
        $detail->assertSee('Simpan ke Kalender');
        $detail->assertSee(route('member.bookings.calendar', $confirmed), false);
        $detail->assertSee('Butuh bantuan untuk pesanan ini?');
        $detail->assertSee('Chat Resepsionis');
        $detail->assertSee('https://wa.me/6281234567890', false);

        // Owner downloads valid ICS
        $icsResponse = $this->actingAs($owner)->get(route('member.bookings.calendar', $confirmed));
        $icsResponse->assertOk();
        $this->assertStringContainsString('text/calendar', (string) $icsResponse->headers->get('Content-Type'));
        $icsResponse->assertSee('BEGIN:VCALENDAR', false);
        $icsResponse->assertSee('TZID:Asia/Makassar', false);
        $icsResponse->assertSee($confirmed->booking_code, false);

        // Authorization & status guard
        $this->actingAs($otherUser)->get(route('member.bookings.calendar', $confirmed))->assertForbidden();
        $this->actingAs($owner)->get(route('member.bookings.calendar', $cancelled))->assertNotFound();
    }

    public function test_points_history_links_back_to_source_booking(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'whatsapp' => '6281234567890',
            'loyalty_balance_cache' => 200,
        ]);

        $booking = Booking::factory()->create([
            'user_id' => $user->id,
            'status' => BookingStatus::Completed,
        ]);

        LoyaltyTransaction::create([
            'user_id' => $user->id,
            'booking_id' => $booking->id,
            'type' => LoyaltyTransactionType::Earn,
            'points' => 200,
            'balance_after' => 200,
            'remaining_points' => 200,
            'description' => "Poin dari booking {$booking->booking_code}",
            'idempotency_key' => "test:link:{$booking->id}",
        ]);

        $response = $this->actingAs($user)->get(route('member.points.index'));

        $response->assertOk();
        $response->assertSee(route('member.bookings.show', $booking), false);
        $response->assertSee($booking->booking_code);
    }

    public function test_booking_detail_shows_difference_payment_amount_and_review_button(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'whatsapp' => '6281234567890',
        ]);

        // Booking waiting for change-request difference payment (400k already paid, 150k remaining)
        $diffBooking = Booking::factory()->create([
            'user_id' => $user->id,
            'status' => BookingStatus::PendingPayment,
            'payment_status' => PaymentStatus::Pending,
            'payment_expires_at' => now()->addHours(12),
            'total_amount' => 550000,
        ]);

        Payment::create([
            'booking_id' => $diffBooking->id,
            'provider' => 'midtrans',
            'provider_order_id' => $diffBooking->booking_code . '-1',
            'attempt_no' => 1,
            'gross_amount' => 400000,
            'status' => PaymentStatus::Paid->value,
        ]);

        Payment::create([
            'booking_id' => $diffBooking->id,
            'provider' => 'midtrans',
            'provider_order_id' => $diffBooking->booking_code . '-CHG-2',
            'attempt_no' => 2,
            'gross_amount' => 150000,
            'status' => PaymentStatus::Unpaid->value,
        ]);

        $diffRes = $this->actingAs($user)->get(route('member.bookings.show', $diffBooking));
        $diffRes->assertOk();
        $diffRes->assertSee('Sisa tagihan selisih');
        $diffRes->assertSee('Bayar Selisih (Rp150.000)');

        // Completed booking without review shows "Tulis Ulasan" directly on detail page
        $completed = Booking::factory()->create([
            'user_id' => $user->id,
            'status' => BookingStatus::Completed,
        ]);

        $completedRes = $this->actingAs($user)->get(route('member.bookings.show', $completed));
        $completedRes->assertOk();
        $completedRes->assertSee('Tulis Ulasan');
        $completedRes->assertSee(route('member.reviews.create', $completed), false);
    }

    public function test_active_bookings_orders_upcoming_above_past_confirmed_and_surfaces_pending_change_indicator(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'whatsapp' => '6281234567890',
        ]);

        // Ongoing multi-night stay whose check-in passed yesterday (checkout still in future -> stays active)
        $ongoingPastCheckIn = Booking::factory()->create([
            'user_id' => $user->id,
            'status' => BookingStatus::Confirmed,
            'check_in' => today()->subDay(),
            'check_out' => today()->addDays(2),
            'room_type_name_snapshot' => 'Kamar Menginap',
        ]);

        // Stay completely ended weeks ago -> auto-completes and moves out of Active into Completed
        $endedPastConfirmed = Booking::factory()->create([
            'user_id' => $user->id,
            'status' => BookingStatus::Confirmed,
            'check_in' => today()->subDays(30),
            'check_out' => today()->subDays(29),
            'room_type_name_snapshot' => 'Kamar Lama',
        ]);

        $todayConfirmed = Booking::factory()->create([
            'user_id' => $user->id,
            'status' => BookingStatus::Confirmed,
            'check_in' => today(),
            'check_out' => today()->addDay(),
            'room_type_name_snapshot' => 'Kamar Hari Ini',
        ]);

        BookingChangeRequest::create([
            'booking_id' => $todayConfirmed->id,
            'user_id' => $user->id,
            'type' => 'reschedule',
            'original_data' => ['check_in' => today()->format('Y-m-d')],
            'requested_data' => ['check_in' => today()->addDays(2)->format('Y-m-d')],
            'price_difference' => 0,
            'status' => 'pending',
        ]);

        // Active tab places upcoming/today booking BEFORE ongoing past-check-in booking,
        // and automatically transitions ended stay out of Active into Completed
        $activeRes = $this->actingAs($user)->get(route('member.bookings.index', ['tab' => 'active']));
        $activeRes->assertOk();
        $activeRes->assertDontSee($endedPastConfirmed->booking_code);
        $activeRes->assertSeeInOrder([
            'Akan Datang',
            $todayConfirmed->booking_code,
            'Check-in hari ini',
            'Pengajuan perubahan sedang diproses',
            'Jadwal Check-in Terlewat',
            $ongoingPastCheckIn->booking_code,
            'Tanggal check-in sudah lewat',
        ]);

        $this->assertSame(BookingStatus::Completed, $endedPastConfirmed->fresh()->status);

        // Dashboard Next Step card also surfaces the pending change indicator
        $dashRes = $this->actingAs($user)->get(route('member.dashboard'));
        $dashRes->assertOk();
        $dashRes->assertSee($todayConfirmed->booking_code);
        $dashRes->assertSee('Pengajuan perubahan sedang menunggu tinjauan admin.');
    }
}

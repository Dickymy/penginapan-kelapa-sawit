<?php

namespace Tests\Feature\Member;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MemberTabFragmentTest extends TestCase
{
    use RefreshDatabase;

    private function createVerifiedMember(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'email_verified_at' => now(),
            'whatsapp' => '6281234567890',
        ], $attributes));
    }

    public function test_ssr_routes_render_full_layout_with_shell_and_vary_header(): void
    {
        $user = $this->createVerifiedMember();

        $tabs = [
            'summary' => route('member.dashboard'),
            'bookings' => route('member.bookings.index'),
            'points' => route('member.points.index'),
            'profile' => route('member.profile.edit'),
        ];

        foreach ($tabs as $tabKey => $url) {
            $response = $this->actingAs($user)->get($url);

            $response->assertOk()
                ->assertSee('<!DOCTYPE html>', false)
                ->assertSee('data-member-shell', false)
                ->assertSee('data-initial-tab="' . $tabKey . '"', false)
                ->assertSee('data-member-skeleton="' . $tabKey . '"', false)
                ->assertSee('data-member-error', false);

            $this->assertStringContainsString('X-Member-Fragment', (string) $response->headers->get('Vary'));
        }
    }

    public function test_fragment_requests_return_json_without_layout_and_with_no_store_headers(): void
    {
        $user = $this->createVerifiedMember(['whatsapp' => null]);

        $tabs = [
            'summary' => [route('member.dashboard'), 'Ringkasan Akun'],
            'bookings' => [route('member.bookings.index'), 'Booking Saya'],
            'points' => [route('member.points.index'), 'Poin Saya'],
            'profile' => [route('member.profile.edit'), 'Profil & Akun'],
        ];

        foreach ($tabs as $tabKey => [$url, $expectedTitle]) {
            $response = $this->actingAs($user)
                ->withHeaders([
                    'X-Member-Fragment' => '1',
                    'Accept' => 'application/json',
                ])
                ->get($url);

            $response->assertOk()
                ->assertJsonPath('tab', $tabKey)
                ->assertJsonPath('title', $expectedTitle)
                ->assertJsonPath('badges.profile', true)
                ->assertJsonPath('badges.bookings', false)
                ->assertJsonStructure(['tab', 'title', 'html', 'badges' => ['bookings', 'profile'], 'server_time']);

            $html = (string) $response->json('html');
            $this->assertNotEmpty($html);
            $this->assertStringNotContainsString('<!DOCTYPE html>', $html);
            $this->assertStringNotContainsString('data-member-shell', $html);
            $this->assertStringNotContainsString('Navigasi area member', $html);

            $this->assertStringContainsString('X-Member-Fragment', (string) $response->headers->get('Vary'));
            $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        }
    }

    public function test_fragment_preserves_query_filters_for_bookings_and_points(): void
    {
        $user = $this->createVerifiedMember();
        $roomType = RoomType::factory()->create(['name' => 'Suite Sawit', 'is_active' => true]);
        $room = Room::factory()->create(['room_type_id' => $roomType->id]);

        Booking::factory()->create([
            'user_id' => $user->id,
            'room_id' => $room->id,
            'booking_code' => 'BKG-202612-9999',
            'room_type_name_snapshot' => 'Suite Sawit',
            'status' => BookingStatus::Completed,
        ]);

        $response = $this->actingAs($user)
            ->withHeaders(['X-Member-Fragment' => '1', 'Accept' => 'application/json'])
            ->get(route('member.bookings.index', ['tab' => 'completed', 'q' => '9999']));

        $response->assertOk();
        $this->assertStringContainsString('BKG-202612-9999', (string) $response->json('html'));

        $pointsResponse = $this->actingAs($user)
            ->withHeaders(['X-Member-Fragment' => '1', 'Accept' => 'application/json'])
            ->get(route('member.points.index', ['filter' => 'in']));

        $pointsResponse->assertOk();
        $this->assertStringContainsString('Belum ada poin masuk', (string) $pointsResponse->json('html'));
    }

    public function test_each_tab_fragment_only_queries_its_own_domain_tables(): void
    {
        $user = $this->createVerifiedMember();

        // Profile tab must NOT query loyalty_transactions
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($user)
            ->withHeaders(['X-Member-Fragment' => '1', 'Accept' => 'application/json'])
            ->get(route('member.profile.edit'))
            ->assertOk();
        $profileSql = strtolower(implode("\n", array_column(DB::getQueryLog(), 'query')));
        DB::disableQueryLog();

        $this->assertStringNotContainsString('loyalty_transactions', $profileSql);
        $this->assertStringContainsString('social_accounts', $profileSql);

        // Points tab must NOT query social_accounts
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($user)
            ->withHeaders(['X-Member-Fragment' => '1', 'Accept' => 'application/json'])
            ->get(route('member.points.index'))
            ->assertOk();
        $pointsSql = strtolower(implode("\n", array_column(DB::getQueryLog(), 'query')));
        DB::disableQueryLog();

        $this->assertStringContainsString('loyalty_transactions', $pointsSql);
        $this->assertStringNotContainsString('social_accounts', $pointsSql);

        // Bookings tab must NOT query loyalty_transactions or social_accounts
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($user)
            ->withHeaders(['X-Member-Fragment' => '1', 'Accept' => 'application/json'])
            ->get(route('member.bookings.index'))
            ->assertOk();
        $bookingsSql = strtolower(implode("\n", array_column(DB::getQueryLog(), 'query')));
        DB::disableQueryLog();

        $this->assertStringNotContainsString('loyalty_transactions', $bookingsSql);
        $this->assertStringNotContainsString('social_accounts', $bookingsSql);
    }

    public function test_non_tab_member_subpages_do_not_activate_shell(): void
    {
        $user = $this->createVerifiedMember();

        $this->actingAs($user)
            ->get(route('member.profile.personal'))
            ->assertOk()
            ->assertDontSee('data-member-shell', false)
            ->assertDontSee('data-member-skeleton', false);
    }

    public function test_subtab_requests_render_only_inner_list_and_skip_static_chrome(): void
    {
        $user = $this->createVerifiedMember();
        $roomType = RoomType::factory()->create(['name' => 'Deluxe Subtab', 'is_active' => true]);
        $room = Room::factory()->create(['room_type_id' => $roomType->id]);

        Booking::factory()->create([
            'user_id' => $user->id,
            'room_id' => $room->id,
            'booking_code' => 'BKG-202612-7777',
            'room_type_name_snapshot' => 'Deluxe Subtab',
            'status' => BookingStatus::Completed,
        ]);

        $bookingsSubtab = $this->actingAs($user)
            ->withHeaders([
                'X-Member-Fragment' => '1',
                'X-Member-Subtab' => '1',
                'Accept' => 'application/json',
            ])
            ->get(route('member.bookings.index', ['tab' => 'completed']));

        $bookingsSubtab->assertOk()
            ->assertJsonPath('tab', 'bookings')
            ->assertJsonPath('subtab', 'completed')
            ->assertJsonPath('counts.completed', 1)
            ->assertJsonStructure(['tab', 'subtab', 'title', 'html', 'counts', 'badges', 'server_time']);

        $bookingsHtml = (string) $bookingsSubtab->json('html');
        $this->assertStringContainsString('BKG-202612-7777', $bookingsHtml);
        $this->assertStringNotContainsString('role="tablist"', $bookingsHtml);
        $this->assertStringContainsString('X-Member-Subtab', (string) $bookingsSubtab->headers->get('Vary'));
        $this->assertStringContainsString('no-store', (string) $bookingsSubtab->headers->get('Cache-Control'));

        // Points sub-tab omits static Saldo Poin card & Ketentuan Poin section
        $pointsSubtab = $this->actingAs($user)
            ->withHeaders([
                'X-Member-Fragment' => '1',
                'X-Member-Subtab' => '1',
                'Accept' => 'application/json',
            ])
            ->get(route('member.points.index', ['filter' => 'out']));

        $pointsSubtab->assertOk()
            ->assertJsonPath('tab', 'points')
            ->assertJsonPath('subtab', 'out')
            ->assertJsonStructure(['tab', 'subtab', 'title', 'html', 'counts', 'badges', 'server_time']);

        $pointsHtml = (string) $pointsSubtab->json('html');
        $this->assertStringContainsString('Belum ada poin terpakai', $pointsHtml);
        $this->assertStringNotContainsString('Saldo Poin Aktif', $pointsHtml);
        $this->assertStringNotContainsString('Ketentuan Poin', $pointsHtml);
    }

    public function test_fragment_endpoints_enforce_authentication_and_email_verification(): void
    {
        $this->withHeaders(['X-Member-Fragment' => '1', 'Accept' => 'application/json'])
            ->get(route('member.points.index'))
            ->assertUnauthorized();

        $unverified = User::factory()->create(['email_verified_at' => null]);

        $this->actingAs($unverified)
            ->withHeaders(['X-Member-Fragment' => '1', 'Accept' => 'application/json'])
            ->get(route('member.points.index'))
            ->assertForbidden();
    }
}

<?php

namespace Tests\Feature\Member;

use App\Enums\BookingStatus;
use App\Mail\CheckinReminderMail;
use App\Mail\PostCheckoutMail;
use App\Models\Booking;
use App\Models\SocialAccount;
use App\Models\User;
use App\Services\EmailDispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

class ProfileAndGoogleSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function mockGoogleUser(string $id, string $email, bool $verified = true): void
    {
        $g = (new SocialiteUser())->map([
            'id' => $id,
            'name' => 'Tamu Google',
            'email' => $email,
            'avatar' => 'https://example.com/avatar.jpg',
        ]);
        $g->user = ['email_verified' => $verified];

        $provider = \Mockery::mock(\Laravel\Socialite\Contracts\Provider::class);
        $provider->shouldReceive('user')->andReturn($g);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }

    public function test_profile_hub_shows_navigation_cards_and_google_status(): void
    {
        $user = User::factory()->create([
            'name' => 'Iky Pratama',
            'email' => 'iky@example.com',
            'password' => null,
            'whatsapp' => null,
            'email_verified_at' => now(),
        ]);

        SocialAccount::create([
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_user_id' => 'google-iky-1',
            'provider_email' => 'iky@example.com',
            'provider_email_verified' => true,
        ]);

        $response = $this->actingAs($user)->get(route('member.profile.edit'));

        $response->assertOk();
        $response->assertSee('Informasi Pribadi');
        $response->assertSee('Perlu dilengkapi');
        $response->assertSee('Keamanan &amp; Metode Masuk', false);
        $response->assertSee('Masuk lewat Google');
        $response->assertSee(route('member.profile.personal'), false);
        $response->assertSee(route('member.profile.security'), false);
        // Form fields should live in dedicated pages, not inline on the hub
        $response->assertDontSee('name="current_password"', false);
        $response->assertDontSee('name="whatsapp"', false);
    }

    public function test_personal_page_renders_and_updates_profile_with_normalized_whatsapp(): void
    {
        $user = User::factory()->create([
            'name' => 'Iky',
            'whatsapp' => null,
            'email_verified_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('member.profile.personal'))
            ->assertOk()
            ->assertSee('Informasi Pribadi');

        $response = $this->actingAs($user)
            ->put(route('member.profile.update'), [
                'name' => 'Iky Pratama',
                'whatsapp' => '0812-3456-7890',
            ]);

        $response->assertRedirect(route('member.profile.personal'));
        $user->refresh();
        $this->assertSame('Iky Pratama', $user->name);
        $this->assertSame('6281234567890', $user->whatsapp);
    }

    public function test_personal_update_validates_required_fields(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->put(route('member.profile.update'), [
                'name' => '',
                'whatsapp' => '',
            ])
            ->assertSessionHasErrors(['name', 'whatsapp']);
    }

    public function test_google_only_user_can_create_local_password_directly_on_security_page(): void
    {
        $user = User::factory()->create([
            'email' => 'iky@example.com',
            'password' => null,
            'email_verified_at' => now(),
        ]);

        SocialAccount::create([
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_user_id' => 'google-iky-2',
            'provider_email' => 'iky@example.com',
            'provider_email_verified' => true,
        ]);

        $this->actingAs($user)
            ->get(route('member.profile.security'))
            ->assertOk()
            ->assertSee('Terhubung')
            ->assertSee('Belum diatur')
            ->assertSee('Buat Kata Sandi');

        $response = $this->actingAs($user)
            ->put(route('member.profile.password.set'), [
                'password' => 'SandiAman123!',
                'password_confirmation' => 'SandiAman123!',
            ]);

        $response->assertRedirect(route('member.profile.security'));
        $user->refresh();
        $this->assertTrue(Hash::check('SandiAman123!', $user->password));

        // Security page now switches to Change Password mode
        $this->actingAs($user)
            ->get(route('member.profile.security'))
            ->assertOk()
            ->assertSee('Ubah Kata Sandi')
            ->assertDontSee('Buat Kata Sandi');
    }

    public function test_set_password_validates_confirmation_and_minimum_length(): void
    {
        $user = User::factory()->create([
            'password' => null,
            'email_verified_at' => now(),
        ]);

        $this->actingAs($user)
            ->put(route('member.profile.password.set'), [
                'password' => '123',
                'password_confirmation' => '456',
            ])
            ->assertSessionHasErrors(['password']);

        $this->assertNull($user->fresh()->password);
    }

    public function test_user_with_existing_password_cannot_use_set_password_endpoint(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('OldPassword123!'),
            'email_verified_at' => now(),
        ]);

        $this->actingAs($user)
            ->put(route('member.profile.password.set'), [
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ])
            ->assertForbidden();

        $this->assertTrue(Hash::check('OldPassword123!', $user->fresh()->password));
    }

    public function test_authenticated_member_can_link_matching_verified_google_account(): void
    {
        $user = User::factory()->create([
            'email' => 'member@example.com',
            'email_verified_at' => now(),
        ]);

        $this->mockGoogleUser('google-link-1', 'member@example.com', true);

        $response = $this->actingAs($user)
            ->withSession(['google_linking_user_id' => $user->id])
            ->get(route('auth.google.callback'));

        $response->assertRedirect(route('member.profile.security'));
        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_user_id' => 'google-link-1',
            'provider_email' => 'member@example.com',
        ]);
        $this->assertAuthenticatedAs($user);
    }

    public function test_authenticated_member_linking_different_google_email_is_rejected_without_switching_account(): void
    {
        $user = User::factory()->create([
            'email' => 'member@example.com',
            'email_verified_at' => now(),
        ]);

        $this->mockGoogleUser('google-other-1', 'other@example.com', true);

        $response = $this->actingAs($user)
            ->withSession(['google_linking_user_id' => $user->id])
            ->get(route('auth.google.callback'));

        $response->assertRedirect(route('member.profile.security'));
        $response->assertSessionHas('error');
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseMissing('social_accounts', [
            'provider_user_id' => 'google-other-1',
        ]);
    }

    public function test_dedicated_whatsapp_page_renders_and_saves_normalized_number(): void
    {
        $user = User::factory()->create([
            'whatsapp' => null,
            'email_verified_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('member.profile.whatsapp'))
            ->assertOk()
            ->assertSee('Tambah Nomor WhatsApp');

        $response = $this->actingAs($user)
            ->put(route('member.profile.update-whatsapp'), [
                'whatsapp' => '0812-3456-7890',
            ]);

        $response->assertRedirect(route('member.dashboard'));
        $this->assertSame('6281234567890', $user->fresh()->whatsapp);

        $this->actingAs($user->fresh())
            ->get(route('member.dashboard'))
            ->assertOk()
            ->assertDontSee('Lengkapi nomor WhatsApp');
    }

    public function test_member_can_manage_email_preferences_and_dispatcher_respects_them(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email' => 'preferensi@example.com',
            'email_verified_at' => now(),
            'whatsapp' => '6281234567890',
        ]);

        $this->actingAs($user)
            ->get(route('member.profile.notifications'))
            ->assertOk()
            ->assertSee('Preferensi Email')
            ->assertSee('Pengingat check-in')
            ->assertSee('Permintaan ulasan setelah menginap');

        // Disable check-in reminders, keep review requests enabled
        $this->actingAs($user)
            ->put(route('member.profile.notifications.update'), [
                'email_review_requests_enabled' => '1',
            ])
            ->assertRedirect(route('member.profile.notifications'));

        $user->refresh();
        $this->assertFalse($user->email_reminders_enabled);
        $this->assertTrue($user->email_review_requests_enabled);

        $this->actingAs($user)
            ->get(route('member.profile.edit'))
            ->assertOk()
            ->assertSee('Hanya permintaan ulasan yang aktif');

        $booking = Booking::factory()->create([
            'user_id' => $user->id,
            'guest_email' => $user->email,
            'status' => BookingStatus::Confirmed,
        ]);

        $dispatcher = app(EmailDispatcher::class);

        $reminderLog = $dispatcher->sendOnce(
            'checkin_reminder',
            $user->email,
            new CheckinReminderMail($booking),
            "test:reminder:{$booking->id}",
            $booking,
            $user,
        );
        $this->assertNull($reminderLog);

        $reviewLog = $dispatcher->sendOnce(
            'post_checkout',
            $user->email,
            new PostCheckoutMail($booking),
            "test:review:{$booking->id}",
            $booking,
            $user,
        );
        $this->assertNotNull($reviewLog);
    }

    public function test_guests_cannot_access_profile_subpages_or_set_password(): void
    {
        $this->get(route('member.profile.personal'))->assertRedirect(route('login'));
        $this->get(route('member.profile.whatsapp'))->assertRedirect(route('login'));
        $this->get(route('member.profile.security'))->assertRedirect(route('login'));
        $this->get(route('member.profile.notifications'))->assertRedirect(route('login'));
        $this->put(route('member.profile.notifications.update'), [])->assertRedirect(route('login'));
        $this->put(route('member.profile.password.set'), [
            'password' => 'SandiAman123!',
            'password_confirmation' => 'SandiAman123!',
        ])->assertRedirect(route('login'));
    }
}

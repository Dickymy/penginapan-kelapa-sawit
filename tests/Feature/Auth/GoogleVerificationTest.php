<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

class GoogleVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function mockGoogle(array $raw): void
    {
        $g = (new SocialiteUser())->map([
            'id' => 'g-123', 'name' => 'Tamu Google', 'email' => 'tamu@example.com', 'avatar' => null,
        ]);
        $g->user = $raw;

        $provider = \Mockery::mock(\Laravel\Socialite\Contracts\Provider::class);
        $provider->shouldReceive('user')->andReturn($g);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }

    public function test_verified_google_email_logs_in_without_verification_mail(): void
    {
        Notification::fake();
        $this->mockGoogle(['email_verified' => true]);

        $this->get(route('auth.google.callback'))->assertRedirect(route('member.dashboard'));

        $this->assertNotNull(User::where('email', 'tamu@example.com')->first()->email_verified_at);
        Notification::assertNothingSent();
    }

    public function test_unverified_google_email_sends_verification_mail_automatically(): void
    {
        Notification::fake();
        $this->mockGoogle(['email_verified' => false]);

        $this->get(route('auth.google.callback'))->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'tamu@example.com')->first();
        Notification::assertSentToTimes($user, VerifyEmail::class, 1);
    }

    public function test_existing_social_account_with_null_verified_at_syncs_when_google_verified(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create(['email' => 'tamu@example.com']);
        \App\Models\SocialAccount::create([
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_user_id' => 'g-123',
            'provider_email' => 'tamu@example.com',
            'provider_email_verified' => true,
        ]);

        $this->mockGoogle(['email_verified' => true]);

        $this->get(route('auth.google.callback'))->assertRedirect(route('member.dashboard'));

        $this->assertNotNull($user->fresh()->email_verified_at);
        Notification::assertNothingSent();
    }

    public function test_existing_social_account_with_unverified_email_sends_verification_mail_automatically(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create(['email' => 'berbeda@example.com']);
        \App\Models\SocialAccount::create([
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_user_id' => 'g-123',
            'provider_email' => 'tamu@example.com',
            'provider_email_verified' => true,
        ]);

        $this->mockGoogle(['email_verified' => true]);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('verification.notice'))
            ->assertSessionHas('status', 'verification-link-sent');

        $this->assertNull($user->fresh()->email_verified_at);
        Notification::assertSentToTimes($user, VerifyEmail::class, 1);
    }

    public function test_first_time_google_link_for_existing_user_with_whatsapp_redirects_to_dashboard(): void
    {
        Notification::fake();
        User::factory()->create([
            'email' => 'tamu@example.com',
            'whatsapp' => '6281234567890',
        ]);

        $this->mockGoogle(['email_verified' => true]);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('member.dashboard'));
    }

    public function test_google_login_respects_safe_contextual_redirect_from_checkout(): void
    {
        Notification::fake();
        $user = User::factory()->create([
            'email' => 'tamu@example.com',
            'whatsapp' => '6281234567890',
        ]);
        \App\Models\SocialAccount::create([
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_user_id' => 'g-123',
            'provider_email' => 'tamu@example.com',
            'provider_email_verified' => true,
        ]);

        $checkoutUrl = '/checkout?room_type_id=1&check_in=2027-01-10&check_out=2027-01-12&guest_count=2';

        $this->get(route('login', ['redirect' => $checkoutUrl]))
            ->assertOk();

        $this->mockGoogle(['email_verified' => true]);

        $this->get(route('auth.google.callback'))
            ->assertRedirect($checkoutUrl);
    }
}

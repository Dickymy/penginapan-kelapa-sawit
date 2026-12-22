<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
    }

    public function test_users_can_login(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('password123'),
            'is_active' => true,
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('member.dashboard'));
    }

    public function test_login_returns_to_safe_contextual_redirect_url(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('password123'),
            'is_active' => true,
        ]);

        $checkoutUrl = '/checkout?room_type_id=1&check_in=2027-01-10&check_out=2027-01-12&guest_count=2';

        $this->get(route('login', ['redirect' => $checkoutUrl]))
            ->assertOk();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect($checkoutUrl);
    }

    public function test_login_preserves_intended_url_from_protected_member_route(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('password123'),
            'is_active' => true,
        ]);

        $this->get(route('member.points.index'))
            ->assertRedirect(route('login'));

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('member.points.index'));
    }

    public function test_login_ignores_unsafe_or_disallowed_redirect_targets(): void
    {
        $unsafeTargets = [
            'https://evil.example/phish',
            '//evil.example/phish',
            '/\\evil.example',
            '/admin/dashboard',
            '/login',
            '/logout',
        ];

        foreach ($unsafeTargets as $target) {
            $user = User::factory()->create([
                'password' => bcrypt('password123'),
                'is_active' => true,
            ]);

            $this->get(route('login', ['redirect' => $target]))
                ->assertOk();

            $response = $this->post('/login', [
                'email' => $user->email,
                'password' => 'password123',
            ]);

            $response->assertRedirect(route('member.dashboard'));
            $this->post('/logout');
        }
    }

    public function test_users_cannot_login_with_wrong_password(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('password123'),
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('password123'),
            'is_active' => false,
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $this->assertGuest();
    }
}

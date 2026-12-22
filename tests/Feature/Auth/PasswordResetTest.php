<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertStatus(200);
        $response->assertSee('Lupa Kata Sandi');
    }

    public function test_reset_password_link_can_be_requested_and_renders_indonesian_email(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
        ]);

        $response = $this->post('/forgot-password', [
            'email' => 'BUDI@example.com',
        ]);

        $response->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
            $mail = $notification->toMail($user);

            $this->assertSame('Atur ulang kata sandi', $mail->subject);
            $this->assertSame(['mail.reset-password', 'mail.text.reset-password'], $mail->view);
            $this->assertSame('Budi Santoso', $mail->viewData['userName']);
            $this->assertStringContainsString('/reset-password/' . $notification->token, $mail->viewData['url']);

            $html = view($mail->view[0], $mail->viewData)->render();
            $text = view($mail->view[1], $mail->viewData)->render();
            $this->assertStringContainsString('Atur ulang kata sandi', $html);
            $this->assertStringContainsString($mail->viewData['url'], $html);
            $this->assertStringContainsString($mail->viewData['url'], $text);

            return true;
        });
    }

    public function test_verify_email_notification_renders_indonesian_email(): void
    {
        $user = User::factory()->unverified()->create([
            'name' => 'Siti Aminah',
            'email' => 'siti@example.com',
        ]);

        $notification = new VerifyEmail;
        $mail = $notification->toMail($user);

        $this->assertSame('Verifikasi alamat email', $mail->subject);
        $this->assertSame(['mail.verify-email', 'mail.text.verify-email'], $mail->view);

        $html = view($mail->view[0], $mail->viewData)->render();
        $text = view($mail->view[1], $mail->viewData)->render();
        $this->assertStringContainsString('Verifikasi email', $html);
        $this->assertStringContainsString(e($mail->viewData['url']), $html);
        $this->assertStringContainsString($mail->viewData['url'], $text);
    }

    public function test_reset_password_link_fails_for_unknown_email(): void
    {
        Notification::fake();

        $response = $this->post('/forgot-password', [
            'email' => 'tidakada@example.com',
        ]);

        $response->assertSessionHasErrors('email');
        Notification::assertNothingSent();
    }

    public function test_reset_password_screen_renders_valid_token_without_duplicate_x_model(): void
    {
        $user = User::factory()->create([
            'email' => 'member@example.com',
        ]);

        $token = Password::broker()->createToken($user);

        $response = $this->get(route('password.reset', [
            'token' => $token,
            'email' => 'MEMBER@example.com',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Atur Ulang Kata Sandi');
        $response->assertDontSee('Tautan Kedaluwarsa');
        $response->assertSee('value="member@example.com"', false);

        // Ensure <input> inside x-password-input does not have duplicate x-model attributes
        $content = $response->getContent();
        preg_match_all('/<input\b[^>]*>/i', $content, $inputs);
        foreach ($inputs[0] as $inputTag) {
            $this->assertLessThanOrEqual(
                1,
                substr_count($inputTag, 'x-model='),
                'Duplicate x-model found on input: ' . $inputTag
            );
        }
    }

    public function test_reset_password_screen_shows_expired_state_for_invalid_or_expired_token(): void
    {
        $user = User::factory()->create([
            'email' => 'member@example.com',
        ]);

        // Invalid token
        $response = $this->get(route('password.reset', [
            'token' => 'invalid-token',
            'email' => $user->email,
        ]));
        $response->assertStatus(200);
        $response->assertSee('Tautan Kedaluwarsa');

        // Expired token
        $token = Password::broker()->createToken($user);
        DB::table('password_reset_tokens')
            ->where('email', $user->email)
            ->update(['created_at' => now()->subMinutes(120)]);

        $expiredResponse = $this->get(route('password.reset', [
            'token' => $token,
            'email' => $user->email,
        ]));
        $expiredResponse->assertStatus(200);
        $expiredResponse->assertSee('Tautan Kedaluwarsa');
    }

    public function test_user_can_reset_password_with_valid_token(): void
    {
        $user = User::factory()->create([
            'email' => 'reset@example.com',
            'password' => Hash::make('OldPass123'),
        ]);

        $token = Password::broker()->createToken($user);

        $response = $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewPass456',
            'password_confirmation' => 'NewPass456',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('status');

        $user->refresh();
        $this->assertTrue(Hash::check('NewPass456', $user->password));
    }

    public function test_user_cannot_reuse_same_password_on_reset(): void
    {
        $user = User::factory()->create([
            'email' => 'samepass@example.com',
            'password' => Hash::make('SamePass123'),
        ]);

        $token = Password::broker()->createToken($user);

        $response = $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'SamePass123',
            'password_confirmation' => 'SamePass123',
        ]);

        $response->assertSessionHasErrors('password');
    }

    public function test_google_user_with_null_password_can_reset_password_and_cannot_login_before_reset(): void
    {
        $user = User::factory()->create([
            'email' => 'googleuser@example.com',
            'password' => null,
            'is_active' => true,
        ]);

        // Login with password while null fails cleanly without error
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'AnyPass123',
        ]);
        $this->assertGuest();

        // Can reset password to set a new password
        $token = Password::broker()->createToken($user);

        $response = $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'GoogleNew123',
            'password_confirmation' => 'GoogleNew123',
        ]);

        $response->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('GoogleNew123', $user->fresh()->password));
    }

    public function test_google_redirect_handles_missing_credentials_gracefully(): void
    {
        config(['services.google.client_id' => '', 'services.google.client_secret' => '']);

        $response = $this->get(route('auth.google'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error');
    }
}

<?php

namespace Tests\Feature\Security;

use App\Http\Middleware\AdminIdleTimeout;
use App\Http\Middleware\EnsureAdminTwoFactorVerified;
use App\Models\Admin;
use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(array $overrides = []): Admin
    {
        return Admin::create(array_merge([
            'name' => 'Admin Security',
            'email' => 'security@example.com',
            'password' => bcrypt('AdminStrong!123'),
            'role' => 'super_admin',
            'is_active' => true,
        ], $overrides));
    }

    public function test_security_headers_are_present_on_responses(): void
    {
        $response = $this->get('/admin/login');

        $response->assertStatus(200);
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('X-Permitted-Cross-Domain-Policies', 'none');
        $response->assertHeader('Cross-Origin-Opener-Policy', 'same-origin-allow-popups');
        $this->assertNotEmpty($response->headers->get('Content-Security-Policy'));
        $this->assertNotEmpty($response->headers->get('Permissions-Policy'));
    }

    public function test_hsts_header_is_set_on_https_requests(): void
    {
        $response = $this->get('https://penginapankelapasawit.biz.id/admin/login');

        $response->assertStatus(200);
        $response->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_admin_account_locks_out_after_failed_attempts(): void
    {
        config(['security.admin_max_login_attempts' => 3, 'security.admin_lockout_minutes' => 15]);
        $admin = $this->createAdmin();

        for ($i = 0; $i < 3; $i++) {
            $this->post('/admin/login', [
                'email' => $admin->email,
                'password' => 'WrongPass123!',
            ]);
        }

        $admin->refresh();
        $this->assertTrue($admin->isLockedOut());
        $this->assertTrue(AuditLog::where('action', 'admin_account_locked')->where('actor_id', $admin->id)->exists());

        // Even with correct password, login must remain blocked during lockout
        $response = $this->post('/admin/login', [
            'email' => $admin->email,
            'password' => 'AdminStrong!123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest('admin');
    }

    public function test_mandatory_2fa_setup_challenge_replay_and_recovery_flow(): void
    {
        config(['security.admin_require_2fa' => true]);
        $admin = $this->createAdmin();

        // 1. Login without 2FA redirects to setup
        $loginRes = $this->post('/admin/login', [
            'email' => $admin->email,
            'password' => 'AdminStrong!123',
        ]);
        $loginRes->assertRedirect(route('admin.two-factor.setup'));

        // Accessing dashboard directly is blocked until 2FA is set up
        $this->get('/admin/dashboard')->assertRedirect(route('admin.two-factor.setup'));

        // 2. Open setup page to generate secret in session
        $setupRes = $this->get(route('admin.two-factor.setup'));
        $setupRes->assertStatus(200);
        $secret = session('admin_2fa_pending_secret');
        $this->assertNotEmpty($secret);

        // 3. Invalid code fails
        $this->post(route('admin.two-factor.confirm'), ['code' => '000000'])
            ->assertSessionHasErrors('code');

        // 4. Valid TOTP confirms 2FA and issues 8 recovery codes
        $google2fa = new Google2FA();
        $validCode = $google2fa->getCurrentOtp($secret);

        $confirmRes = $this->post(route('admin.two-factor.confirm'), ['code' => $validCode]);
        $confirmRes->assertRedirect(route('admin.two-factor.recovery-codes'));

        $admin->refresh();
        $this->assertTrue($admin->hasTwoFactorEnabled());
        $this->assertEquals(8, $admin->remainingRecoveryCodesCount());

        $recoveryCodes = session('admin_2fa_fresh_recovery_codes');
        $this->assertCount(8, $recoveryCodes);

        // Dashboard is now accessible
        $this->get('/admin/dashboard')->assertStatus(200);

        // 5. Logout and re-login -> must go to 2FA challenge
        $this->post('/admin/logout');
        $reloginRes = $this->post('/admin/login', [
            'email' => $admin->email,
            'password' => 'AdminStrong!123',
        ]);
        $reloginRes->assertRedirect(route('admin.two-factor.challenge'));
        $this->get('/admin/dashboard')->assertRedirect(route('admin.two-factor.challenge'));

        // 6. Replaying the same TOTP code used during setup must fail
        $this->post(route('admin.two-factor.verify'), ['code' => $validCode])
            ->assertSessionHasErrors('code');

        // 7. Using a valid one-time recovery code succeeds and consumes it
        $firstRecovery = $recoveryCodes[0];
        $this->post(route('admin.two-factor.verify'), ['recovery_code' => $firstRecovery])
            ->assertRedirect(route('admin.dashboard'));

        $admin->refresh();
        $this->assertEquals(7, $admin->remainingRecoveryCodesCount());

        // 8. Reusing the same recovery code must fail
        $this->post('/admin/logout');
        $this->post('/admin/login', [
            'email' => $admin->email,
            'password' => 'AdminStrong!123',
        ]);
        $this->post(route('admin.two-factor.verify'), ['recovery_code' => $firstRecovery])
            ->assertSessionHasErrors('recovery_code');
    }

    public function test_admin_idle_timeout_logs_out_inactive_session(): void
    {
        config(['security.admin_idle_timeout_minutes' => 30]);
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin, 'admin')
            ->withSession([
                AdminIdleTimeout::SESSION_KEY => now()->subMinutes(45)->timestamp,
            ])
            ->get('/admin/dashboard');

        $response->assertRedirect(route('admin.login'));
        $this->assertGuest('admin');
    }

    public function test_admin_password_update_requires_strong_password(): void
    {
        $admin = $this->createAdmin();

        // Weak password rejected
        $this->actingAs($admin, 'admin')
            ->put(route('admin.security.password'), [
                'current_password' => 'AdminStrong!123',
                'password' => 'weakpass',
                'password_confirmation' => 'weakpass',
            ])
            ->assertSessionHasErrors('password');

        // Strong 12+ char mixed + number + symbol password accepted
        $this->actingAs($admin, 'admin')
            ->put(route('admin.security.password'), [
                'current_password' => 'AdminStrong!123',
                'password' => 'SuperSecure#2026!',
                'password_confirmation' => 'SuperSecure#2026!',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertTrue(AuditLog::where('action', 'admin_password_changed')->where('actor_id', $admin->id)->exists());
    }

    public function test_admin_upload_rejects_php_file_disguised_as_jpg(): void
    {
        $tempRoot = sys_get_temp_dir() . '/pks-sec-test-' . uniqid();
        mkdir($tempRoot, 0775, true);
        Storage::set('public', Storage::build(['driver' => 'local', 'root' => $tempRoot, 'url' => '/storage']));

        $admin = $this->createAdmin();

        $fakePhpAsJpg = UploadedFile::fake()->createWithContent(
            'shell.jpg',
            '<?php system($_GET["cmd"]); ?>'
        );

        $response = $this->actingAs($admin, 'admin')
            ->postJson(route('admin.upload.image'), [
                'file' => $fakePhpAsJpg,
                'directory' => 'galleries',
            ]);

        $response->assertStatus(422);
        @rmdir($tempRoot);
    }

    public function test_admin_upload_rejects_gif_and_accepts_valid_jpg(): void
    {
        $tempRoot = sys_get_temp_dir() . '/pks-sec-test-' . uniqid();
        mkdir($tempRoot, 0775, true);
        Storage::set('public', Storage::build(['driver' => 'local', 'root' => $tempRoot, 'url' => '/storage']));

        $admin = $this->createAdmin();

        $gif = UploadedFile::fake()->create('anim.gif', 10, 'image/gif');
        $this->actingAs($admin, 'admin')
            ->postJson(route('admin.upload.image'), [
                'file' => $gif,
                'directory' => 'galleries',
            ])
            ->assertStatus(422);

        $validJpg = UploadedFile::fake()->image('kamar.jpg', 640, 480);
        $ok = $this->actingAs($admin, 'admin')
            ->postJson(route('admin.upload.image'), [
                'file' => $validJpg,
                'directory' => 'galleries',
            ]);

        $ok->assertStatus(200)->assertJson(['success' => true]);
        $storedPath = $ok->json('path');
        $this->assertStringStartsWith('galleries/', $storedPath);
        $this->assertStringNotContainsString('kamar', $storedPath);
    }
}

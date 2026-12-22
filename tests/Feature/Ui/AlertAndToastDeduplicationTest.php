<?php

namespace Tests\Feature\Ui;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlertAndToastDeduplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_google_login_cancel_shows_single_calm_notification(): void
    {
        $response = $this->followingRedirects()
            ->get('/auth/google/callback?error=access_denied');

        $response->assertOk();
        $html = $response->getContent();

        $this->assertEquals(1, substr_count($html, 'Login dengan Google dibatalkan.'));
    }

    public function test_public_login_error_flash_is_rendered_only_once(): void
    {
        $message = 'Login dengan Google tidak berhasil. Silakan coba lagi atau masuk pakai email.';

        $response = $this->withSession(['error' => $message])->get('/login');
        $response->assertOk();

        $this->assertEquals(1, substr_count($response->getContent(), $message));
    }

    public function test_duplicate_error_and_toast_error_flash_deduplicates_to_one(): void
    {
        $message = 'Sesi pembayaran sudah habis.';

        $response = $this->withSession([
            'error' => $message,
            'toast_error' => $message,
        ])->get('/login');

        $response->assertOk();
        $this->assertEquals(1, substr_count($response->getContent(), $message));
    }

    public function test_contact_success_flash_is_rendered_only_once(): void
    {
        $message = 'Pesan Anda berhasil terkirim.';

        $response = $this->withSession(['success' => $message])->get('/hubungi');
        $response->assertOk();

        $this->assertEquals(1, substr_count($response->getContent(), $message));
    }

    public function test_member_area_flash_messages_render_once_and_translate_fortify_status(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'whatsapp' => '6281234567890',
        ]);

        $response = $this->actingAs($user)
            ->withSession(['status' => 'profile-information-updated'])
            ->get('/member/profile');

        $response->assertOk();
        $html = $response->getContent();

        $this->assertStringNotContainsString('profile-information-updated', $html);
        $this->assertEquals(1, substr_count($html, 'Profil berhasil diperbarui.'));
    }
}

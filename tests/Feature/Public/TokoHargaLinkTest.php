<?php

namespace Tests\Feature\Public;

use App\Support\TokoHargaUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TokoHargaLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_toko_harga_link_is_hidden_when_url_is_empty(): void
    {
        config(['services.toko.harga_url' => '']);

        $this->assertFalse(TokoHargaUrl::isConfigured());
        $this->assertSame('', TokoHargaUrl::url());
        $this->assertSame('', TokoHargaUrl::url('Beras'));

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Cek Harga Toko')
            ->assertDontSee('Buka Daftar Harga');

        $this->get(route('nearby-places'))
            ->assertOk()
            ->assertDontSee('Cek Harga Barang')
            ->assertDontSee('Buka Daftar Harga');
    }

    public function test_toko_harga_link_is_shown_with_penginapan_source_marker_and_safe_attributes(): void
    {
        $url = 'https://sembakoarkhan.biz.id';
        config(['services.toko.harga_url' => $url]);

        $expectedMain = $url . '/?dari=penginapan';
        $expectedMinuman = $url . '/?k=Minuman&amp;dari=penginapan';
        $expectedBeras = $url . '/?k=Beras&amp;dari=penginapan';

        $this->assertTrue(TokoHargaUrl::isConfigured());
        $this->assertSame($expectedMain, TokoHargaUrl::url());
        $this->assertSame($url . '/?k=Mie%20%26%20Instan&dari=penginapan', TokoHargaUrl::url('Mie & Instan'));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Cek Harga Toko')
            ->assertSee('Buka Daftar Harga')
            ->assertSee($expectedMinuman, false)
            ->assertSee('href="' . $expectedMain . '" target="_blank" rel="noopener noreferrer"', false)
            ->assertDontSee('toko-sembako-arkhan.webp');

        $this->get(route('nearby-places'))
            ->assertOk()
            ->assertSee('Cek Harga Barang')
            ->assertSee('Buka Daftar Harga')
            ->assertSee($expectedBeras, false)
            ->assertSee('href="' . $expectedMain . '" target="_blank" rel="noopener noreferrer"', false)
            ->assertDontSee('toko-sembako-arkhan.webp')
            ->assertDontSee('Lihat di Google Maps')
            ->assertDontSee('Lihat Peta &amp; Lokasi', false);
    }
}

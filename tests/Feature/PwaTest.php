<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_manifest_valid_dan_semua_ikon_tersedia(): void
    {
        $manifest = json_decode((string) file_get_contents(public_path('manifest.webmanifest')), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('/', $manifest['start_url']);
        $this->assertSame('id', $manifest['lang']);

        $ukuran = [];
        foreach ($manifest['icons'] as $ikon) {
            $this->assertFileExists(public_path(ltrim($ikon['src'], '/')));
            $ukuran[] = $ikon['sizes'].':'.$ikon['purpose'];
        }

        $this->assertContains('192x192:any', $ukuran);
        $this->assertContains('512x512:any', $ukuran);
        $this->assertContains('512x512:maskable', $ukuran);
    }

    public function test_head_menautkan_manifest_dan_ikon_apple(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('rel="manifest"', false)
            ->assertSee('apple-touch-icon', false)
            ->assertSee('name="theme-color"', false);
    }

    public function test_service_worker_hanya_menyimpan_aset_statis_dan_tidak_menyentuh_api_atau_halaman(): void
    {
        $sw = (string) file_get_contents(public_path('sw.js'));

        // Daftar putih jalur yang boleh disimpan
        $this->assertStringContainsString('BOLEH_CACHE', $sw);
        $this->assertStringContainsString('/^\/build\/assets\//', $sw);

        // Tidak ada pola yang mengizinkan halaman terautentikasi, foto privat, atau API masuk cache
        foreach (['/api', 'donasi', '/admin', '/pic', '/mitra', 'csrf'] as $terlarang) {
            $this->assertStringNotContainsString("pathname.startsWith('{$terlarang}", $sw);
        }

        // Navigasi selalu ke jaringan dan tidak disimpan
        $this->assertStringContainsString("request.mode === 'navigate'", $sw);
        $this->assertStringNotContainsString('cache.put(request', explode("request.mode === 'navigate'", $sw)[0]);

        $this->assertFileExists(public_path('offline.html'));
    }
}

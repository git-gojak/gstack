<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * PWA (PRD F12, opsional): supaya aplikasi bisa dipasang di layar utama HP.
 */
class PwaTest extends TestCase
{
    public function test_halaman_memuat_manifest_dan_ikon(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('rel="manifest" href="/manifest.webmanifest"', false)
            ->assertSee('rel="apple-touch-icon" href="/icons/apple-touch-icon.png"', false);
    }

    public function test_halaman_login_juga_memuat_manifest(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('rel="manifest" href="/manifest.webmanifest"', false);
    }

    public function test_manifest_valid_dan_punya_ikon(): void
    {
        $isi = json_decode(file_get_contents(public_path('manifest.webmanifest')), true);

        $this->assertIsArray($isi);
        $this->assertSame('GLaravel', $isi['name']);
        $this->assertSame('standalone', $isi['display']);
        $this->assertSame('/', $isi['start_url']);
        $this->assertNotEmpty($isi['icons']);
        foreach ($isi['icons'] as $ikon) {
            $this->assertFileExists(public_path(ltrim($ikon['src'], '/')));
        }
    }

    public function test_service_worker_ada_dan_tidak_menyimpan_cache_halaman(): void
    {
        $isi = file_get_contents(public_path('sw.js'));

        $this->assertNotEmpty($isi);
        $this->assertStringContainsString("addEventListener('fetch'", $isi);
        // Harus menolak menyimpan cache navigasi/HTML — hanya aset statis.
        $this->assertStringNotContainsString("mode === 'navigate'", $isi);
    }
}

<?php

namespace Tests\Feature;

use Tests\TestCase;

class PanduanTest extends TestCase
{
    public function test_panduan_terbuka_tanpa_login_dan_tanpa_database(): void
    {
        $this->get('/panduan')
            ->assertOk()
            ->assertSee('Panduan Pengguna')
            ->assertSee('Panduan Admin')
            ->assertSee('Mengganti Password')
            ->assertSee('Mencatat Maintenance')
            // Fitur yang belum ada tidak dijelaskan.
            ->assertDontSee('PIN')
            ->assertDontSee('Scanner');
    }

    public function test_tautan_panduan_ada_di_menu_dan_tidak_menjadi_belum_tersedia(): void
    {
        $this->get('/panduan')->assertSee('href="'.url('/panduan').'"', false)->assertDontSee("'Panduan')", false);
    }
}

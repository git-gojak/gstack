<?php

namespace Tests\Feature;

use Tests\TestCase;

class DashboardTest extends TestCase
{
    public function test_dashboard_tampil(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('GLaravel')
            ->assertSee('Data contoh')
            ->assertSee('Monitoring Jadwal')
            ->assertSee('FIN-PC-03')
            ->assertSee('Pindai QR')
            ->assertSee('Pilih tema');
    }
}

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
            ->assertSee('Belum ada data')
            ->assertSee('Pilih tema');
    }
}

<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PengajuanTintaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['glaravel.neon_auth_url' => 'https://auth.test']);
        Http::preventStrayRequests();

        foreach (['printers', 'users'] as $tabel) {
            Schema::dropIfExists($tabel);
        }

        Schema::create('users', function (Blueprint $table) {
            foreach (['id', 'auth_user_id', 'nama', 'email', 'role'] as $kolom) {
                $table->string($kolom);
            }
            $table->boolean('is_active');
        });
        DB::table('users')->insert(['id' => 'u1', 'auth_user_id' => 'a1', 'nama' => 'Admin Uji', 'email' => 'admin@contoh.test', 'role' => 'Admin', 'is_active' => true]);

        Schema::create('printers', function (Blueprint $table) {
            foreach (['id', 'serial', 'unit', 'merek', 'model', 'tinta', 'status'] as $kolom) {
                $table->string($kolom)->nullable();
            }
        });
    }

    private function sebagaiAdmin(): void
    {
        Http::fake(['https://auth.test/get-session' => Http::response(['user' => ['id' => 'a1']])]);
        $this->withSession(['admin' => ['id' => 'a1', 'nama' => 'Admin Uji', 'email' => 'admin@contoh.test', 'neon' => 'session_token=abc']]);
    }

    private function tambahPrinter(array $override = []): void
    {
        static $i = 0;
        $i++;
        DB::table('printers')->insert(array_merge([
            'id' => sprintf('00000000-0000-0000-0000-%012d', $i),
            'serial' => "SN$i", 'unit' => "UNIT$i", 'merek' => 'Epson', 'model' => 'L3210', 'tinta' => '003', 'status' => 'Aktif',
        ], $override));
    }

    public function test_bukan_admin_tidak_bisa_membuka_halaman(): void
    {
        $this->get('/pengajuan-tinta')->assertRedirect('/login');
        $this->get('/pengajuan-tinta/pdf')->assertRedirect('/login');
    }

    public function test_admin_bisa_membuka_halaman(): void
    {
        $this->sebagaiAdmin();
        $this->tambahPrinter();

        $this->get('/pengajuan-tinta')->assertOk()->assertSee('Pengajuan Tinta');
    }

    public function test_printer_arsip_tidak_dihitung(): void
    {
        $this->sebagaiAdmin();
        $this->tambahPrinter(['unit' => 'A', 'tinta' => '001', 'status' => 'Arsip']);
        $this->tambahPrinter(['unit' => 'B', 'tinta' => '001', 'status' => 'Aktif']);

        $hasil = app(\App\Services\InkRequestService::class)->hitung();

        $this->assertSame(1, $hasil['printer_aktif']);
        $this->assertSame(1, $hasil['printer_terhitung']);
    }

    public function test_unit_kosong_atau_tipe_tidak_dikenali_masuk_tidak_terhitung(): void
    {
        $this->tambahPrinter(['unit' => '', 'tinta' => '003']);
        $this->tambahPrinter(['unit' => 'C', 'tinta' => 'XYZ']);
        $this->tambahPrinter(['unit' => 'D', 'tinta' => '001 003']); // dua tipe sekaligus → tidak dikenali

        $hasil = app(\App\Services\InkRequestService::class)->hitung();

        $this->assertCount(3, $hasil['tidak_terhitung']);
        $this->assertSame(0, $hasil['printer_terhitung']);
    }

    public function test_hitungan_botol_per_printer(): void
    {
        $this->tambahPrinter(['unit' => 'A', 'tinta' => '001']);
        $this->tambahPrinter(['unit' => 'A', 'tinta' => '001']);

        $hasil = app(\App\Services\InkRequestService::class)->hitung();

        $this->assertCount(1, $hasil['rincian']);
        $baris = $hasil['rincian'][0];
        $this->assertSame(2, $baris['printer']);
        $this->assertSame(4, $baris['jumlah']['BK']); // 2 printer x 2 botol
        $this->assertSame(2, $baris['jumlah']['C']);
        $this->assertSame(2, $baris['jumlah']['M']);
        $this->assertSame(2, $baris['jumlah']['Y']);
        $this->assertSame(10, $baris['botol']);
        $this->assertSame(4 * 225000 + 2 * 110000 + 2 * 110000 + 2 * 110000, $baris['biaya']);
    }

    public function test_dibagi_rata_ke_empat_tahap(): void
    {
        // 8 printer tipe 001 di satu unit → BK 16 botol, dibagi rata 4-4-4-4 ke 4 tahap.
        for ($i = 0; $i < 8; $i++) {
            $this->tambahPrinter(['unit' => 'A', 'tinta' => '001']);
        }

        $hasil = app(\App\Services\InkRequestService::class)->hitung();

        $this->assertCount(4, $hasil['tahap']);
        foreach ($hasil['tahap'] as $t) {
            $this->assertSame(4, $t['rincian'][0]['jumlah']['BK']);
        }

        $totalPersen = array_sum(array_column($hasil['tahap'], 'persen'));
        $this->assertEqualsWithDelta(100.0, $totalPersen, 0.01);
    }

    public function test_pdf_bisa_diunduh_admin(): void
    {
        $this->sebagaiAdmin();
        $this->tambahPrinter();

        $respons = $this->get('/pengajuan-tinta/pdf');

        $respons->assertOk();
        $this->assertSame('application/pdf', $respons->headers->get('content-type'));
    }
}

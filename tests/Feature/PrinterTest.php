<?php

namespace Tests\Feature;

use App\Services\PrinterService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PrinterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['glaravel.neon_auth_url' => 'https://auth.test']);
        Http::preventStrayRequests();

        // Tiruan tabel dan view database lama.
        DB::statement('drop view if exists printers_public_data');
        Schema::dropIfExists('printers');
        Schema::create('printers', function (Blueprint $table) {
            foreach (['id', 'serial', 'serial_public', 'unit', 'merek', 'model', 'tinta', 'ftp', 'status'] as $kolom) {
                $table->string($kolom)->nullable();
            }
        });
        DB::statement("create view printers_public_data as select id, serial_public as serial, unit, merek, model, tinta, ftp, status from printers where lower(status) <> 'arsip'");

        for ($i = 1; $i <= 12; $i++) {
            DB::table('printers')->insert([
                'id' => sprintf('00000000-0000-0000-0000-%012d', $i), 'serial' => "SN-RAHASIA-$i", 'serial_public' => "********$i", 'unit' => "UNIT$i", 'merek' => 'Epson', 'model' => "L$i",
                'tinta' => '003', 'ftp' => sprintf('2021-%02d-15', $i), 'status' => 'Aktif',
            ]);
        }
        DB::table('printers')->insert(['id' => '00000000-0000-0000-0000-000000000099', 'serial' => 'SN-ARSIP', 'serial_public' => '****', 'unit' => 'LAMA', 'merek' => 'HP', 'model' => 'X', 'tinta' => '664', 'ftp' => '2015-01-01', 'status' => 'Arsip']);

        Schema::dropIfExists('users');
        Schema::create('users', function (Blueprint $table) {
            foreach (['auth_user_id', 'nama', 'email', 'role'] as $kolom) {
                $table->string($kolom);
            }
            $table->boolean('is_active');
        });
        DB::table('users')->insert(['auth_user_id' => 'a1', 'nama' => 'Admin Uji', 'email' => 'admin@contoh.test', 'role' => 'Admin', 'is_active' => true]);
    }

    private function sebagaiAdmin(): void
    {
        Http::fake(['https://auth.test/get-session' => Http::response(['user' => ['id' => 'a1']])]);
        $this->withSession(['admin' => ['id' => 'a1', 'nama' => 'Admin Uji', 'email' => 'admin@contoh.test', 'neon' => 'session_token=abc']]);
    }

    public function test_pengunjung_melihat_serial_tersamar_tanpa_arsip(): void
    {
        $this->get('/printer')
            ->assertOk()
            ->assertSee('Total 12 printer aktif')
            ->assertSee('Menampilkan 1–10 dari 12')
            ->assertSee('********1')
            ->assertDontSee('SN-RAHASIA')
            ->assertDontSee('LAMA')
            ->assertDontSee('Tampilkan arsip')
            ->assertSeeInOrder(['</table>', 'form="cari-printer"'], false);
    }

    public function test_pencarian_pengunjung_tidak_mencocokkan_serial_asli(): void
    {
        $this->get('/printer?q=rahasia')->assertSee('Tidak ada printer yang cocok');
        $this->get('/printer?q=unit7')->assertSee('UNIT7')->assertDontSee('UNIT8');
        $this->get('/printer?q=%25')->assertSee('Tidak ada printer yang cocok');
    }

    public function test_admin_melihat_serial_lengkap_dan_bisa_menampilkan_arsip(): void
    {
        $this->sebagaiAdmin();

        $this->get('/printer?q=rahasia-5')->assertSee('SN-RAHASIA-5')->assertDontSee('disamarkan');
        $this->get('/printer')->assertSee('(1 diarsipkan)')->assertDontSee('SN-ARSIP');
        $this->get('/printer?arsip=1')->assertSee('SN-ARSIP')->assertSee('Sembunyikan arsip');
    }

    public function test_pengunjung_tidak_bisa_memaksa_arsip(): void
    {
        $this->get('/printer?arsip=1')->assertOk()->assertDontSee('LAMA');
    }

    public function test_urut_paginasi_dan_parameter_aneh(): void
    {
        $this->get('/printer?urut=ftp&arah=naik')->assertSeeInOrder(['UNIT1<', 'UNIT2<'], false);
        // Masa pakai terpendek (FTP terbaru) lebih dulu.
        $this->get('/printer?urut=mp&arah=naik')->assertSeeInOrder(['UNIT9<', 'UNIT8<'], false);
        $this->get('/printer?hal=2')->assertSee('Menampilkan 11–12 dari 12');
        $this->get('/printer?hal=99&per=semua')->assertSee('Menampilkan 1–12 dari 12');
        $this->get('/printer?urut=drop&per=999&q[]=x')->assertOk()->assertSee('Menampilkan 1–10 dari 12');
    }

    public function test_database_gagal_menampilkan_pesan(): void
    {
        DB::statement('drop view printers_public_data');

        $this->get('/printer')->assertOk()->assertSee('Data gagal dimuat');
    }

    public function test_masa_pakai(): void
    {
        $hariIni = CarbonImmutable::parse('2026-12-15', 'Asia/Jakarta');

        $this->assertSame('5 tahun 10 bulan 25 hari', PrinterService::masaPakai('2021-01-20', $hariIni));
        $this->assertSame('1 tahun', PrinterService::masaPakai('2025-12-15', $hariIni));
        $this->assertSame('0 hari', PrinterService::masaPakai('2026-12-15', $hariIni));
        $this->assertSame('-', PrinterService::masaPakai('2027-01-01', $hariIni));
        $this->assertSame('-', PrinterService::masaPakai(null, $hariIni));
        $this->assertSame('-', PrinterService::masaPakai('bukan tanggal', $hariIni));
    }
}

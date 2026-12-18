<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class EvaluasiPerangkatTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['glaravel.neon_auth_url' => 'https://auth.test']);
        Http::preventStrayRequests();

        DB::statement('drop view if exists computers_public_data');
        Schema::dropIfExists('computers');
        Schema::create('computers', function (Blueprint $table) {
            $table->string('id')->nullable();
            foreach (['komputer', 'komputer_public', 'merek', 'model', 'serial', 'serial_public', 'tahun', 'cpu', 'core', 'thread', 'ram', 'storage', 'gpu', 'os', 'pengguna', 'pengguna_public', 'status'] as $kolom) {
                $table->string($kolom)->nullable();
            }
        });
        DB::statement("create view computers_public_data as select id, tahun, komputer_public as komputer, merek, model, serial_public as serial, cpu, core, thread, ram, storage, gpu, os, pengguna_public as pengguna, status from computers where lower(status) <> 'arsip'");

        DB::statement('drop view if exists printers_public_data');
        Schema::dropIfExists('printers');
        Schema::create('printers', function (Blueprint $table) {
            foreach (['id', 'serial', 'serial_public', 'unit', 'merek', 'model', 'tinta', 'ftp', 'status'] as $kolom) {
                $table->string($kolom)->nullable();
            }
        });
        DB::statement("create view printers_public_data as select id, serial_public as serial, unit, merek, model, tinta, ftp, status from printers where lower(status) <> 'arsip'");

        Schema::dropIfExists('maintenance');
        Schema::create('maintenance', function (Blueprint $table) {
            foreach (['tanggal', 'jenis_aset', 'nama_aset', 'serial', 'kegiatan', 'keterangan'] as $kolom) {
                $table->string($kolom)->nullable();
            }
        });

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

    private function komputer(array $data): void
    {
        $tahunSekarang = (int) now('Asia/Jakarta')->format('Y');
        DB::table('computers')->insert(array_merge([
            'id' => (string) Str::uuid(),
            'komputer' => 'PC-ASLI', 'komputer_public' => 'PC**',
            'serial' => 'SN-RAHASIA', 'serial_public' => '****',
            'tahun' => $tahunSekarang, 'cpu' => 'Intel Core i7-10700', 'core' => '8', 'thread' => '16',
            'ram' => '16GB DDR4', 'storage' => 'NVMe 512GB', 'status' => 'Aktif',
        ], $data));
    }

    private function printer(array $data): void
    {
        DB::table('printers')->insert(array_merge([
            'id' => (string) Str::uuid(),
            'serial' => 'SNP-1', 'serial_public' => '***1', 'unit' => 'PERPUS', 'status' => 'Aktif',
            'ftp' => now('Asia/Jakarta')->subYears(2)->format('Y-m-d'),
        ], $data));
    }

    public function test_komputer_arsip_tidak_dievaluasi(): void
    {
        $this->komputer(['status' => 'Arsip']);

        $this->get('/evaluasi/komputer')
            ->assertOk()
            ->assertSee('Total 0 perangkat')
            ->assertSee('Belum ada perangkat aktif untuk dievaluasi.');
    }

    public function test_pengunjung_melihat_nama_dan_serial_tersamar(): void
    {
        $this->komputer([]);

        $this->get('/evaluasi/komputer')
            ->assertOk()
            ->assertSee('PC**')
            ->assertDontSee('PC-ASLI');
    }

    public function test_admin_melihat_data_asli(): void
    {
        $this->komputer([]);
        $this->sebagaiAdmin();

        $this->get('/evaluasi/komputer')
            ->assertOk()
            ->assertSee('PC-ASLI')
            ->assertSee('SN-RAHASIA');
    }

    public function test_usia_komputer_lebih_dari_12_tahun_perlu_diganti(): void
    {
        $this->komputer(['tahun' => (int) now('Asia/Jakarta')->format('Y') - 13, 'cpu' => 'Ryzen 7', 'ram' => '16GB DDR4', 'storage' => 'NVMe']);

        $this->get('/evaluasi/komputer')->assertOk()->assertSee('13 tahun')->assertSee('Usia perangkat melewati batas');
    }

    public function test_intel_generasi_rendah_memaksa_hasil_perlu_diganti(): void
    {
        // Generasi 3 (model 4 digit, dua digit awal < 10): tetap Perlu Diganti walau RAM/storage/usia bagus.
        $this->komputer(['cpu' => 'Intel Core i5-3470', 'tahun' => (int) now('Asia/Jakarta')->format('Y'), 'ram' => '16GB DDR4', 'storage' => 'NVMe 512GB']);

        $this->get('/evaluasi/komputer')
            ->assertOk()
            ->assertSee('platform lama')
            ->assertSeeInOrder(['Perlu Diganti']);
    }

    public function test_intel_generasi_tinggi_layak(): void
    {
        // i7-10700: model 5 digit -> generasi 10 (dua digit awal) -> Layak.
        $this->komputer(['cpu' => 'Intel Core i7-10700', 'ram' => '16GB DDR4', 'storage' => 'NVMe', 'tahun' => (int) now('Asia/Jakarta')->format('Y')]);

        $this->get('/evaluasi/komputer')->assertOk()->assertSee('Generasi 10');
    }

    public function test_prosesor_non_intel_menggunakan_gabungan_kelas_core_thread(): void
    {
        // Ryzen 5 (kelas Layak) + core 6 (Layak) + thread 12 (Layak) -> gabungan Layak.
        $this->komputer(['cpu' => 'AMD Ryzen 5 5600X', 'core' => '6', 'thread' => '12', 'ram' => '16GB DDR4', 'storage' => 'NVMe', 'tahun' => (int) now('Asia/Jakarta')->format('Y')]);

        $this->get('/evaluasi/komputer')->assertOk()->assertSee('gabungan aturan kelas CPU, Core, dan Thread');
    }

    public function test_ram_ddr3_perlu_diganti(): void
    {
        $this->komputer(['ram' => '8GB DDR3', 'cpu' => 'Ryzen 7', 'storage' => 'NVMe', 'tahun' => (int) now('Asia/Jakarta')->format('Y')]);

        $this->get('/evaluasi/komputer')->assertOk()->assertSee('RAM menggunakan DDR3.');
    }

    public function test_ram_kapasitas_di_bawah_minimum_perlu_diganti(): void
    {
        $this->komputer(['ram' => '2GB DDR4', 'cpu' => 'Ryzen 7', 'storage' => 'NVMe', 'tahun' => (int) now('Asia/Jakarta')->format('Y')]);

        $this->get('/evaluasi/komputer')->assertOk()->assertSee('Kapasitas RAM berada di bawah batas minimum.');
    }

    public function test_storage_hdd_perlu_diganti(): void
    {
        $this->komputer(['storage' => 'HDD 1TB', 'cpu' => 'Ryzen 7', 'ram' => '16GB DDR4', 'tahun' => (int) now('Asia/Jakarta')->format('Y')]);

        $this->get('/evaluasi/komputer')->assertOk()->assertSee('Storage yang tercatat hanya HDD.');
    }

    public function test_aturan_khusus_non_intel_memaksa_perlu_diganti(): void
    {
        // Non-Intel, usia >= 9, kelas cpu 3 (Ryzen 3), core <= 2, RAM DDR3.
        $this->komputer([
            'cpu' => 'AMD Ryzen 3 2200G', 'core' => '2', 'thread' => '4',
            'ram' => '4GB DDR3', 'storage' => 'HDD', 'tahun' => (int) now('Asia/Jakarta')->format('Y') - 9,
        ]);

        $this->get('/evaluasi/komputer')
            ->assertOk()
            ->assertSee('Platform perangkat tidak layak di-upgrade berdasarkan kombinasi usia, kelas prosesor, core, dan jenis RAM.');
    }

    public function test_printer_arsip_tidak_dievaluasi(): void
    {
        $this->printer(['status' => 'Arsip']);

        $this->get('/evaluasi/printer')->assertOk()->assertSee('Belum ada perangkat aktif untuk dievaluasi.');
    }

    public function test_printer_usia_dan_label_tersamar_untuk_publik(): void
    {
        $this->printer(['ftp' => now('Asia/Jakarta')->subYears(9)->format('Y-m-d')]);

        $this->get('/evaluasi/printer')
            ->assertOk()
            ->assertSee('***1')
            ->assertDontSee('SNP-1')
            ->assertSee('Usia printer melewati batas');
    }

    public function test_jumlah_perbaikan_dihitung_dari_riwayat_maintenance(): void
    {
        $this->printer(['serial' => 'SNP-COUNT', 'serial_public' => '***NT', 'ftp' => now('Asia/Jakarta')->subYears(1)->format('Y-m-d')]);

        foreach (range(1, 2) as $i) {
            DB::table('maintenance')->insert([
                'tanggal' => '2026-01-0'.$i, 'jenis_aset' => 'Printer', 'serial' => ' snp-count ',
                'kegiatan' => 'Perbaikan', 'nama_aset' => 'PERPUS',
            ]);
        }
        // Kegiatan "Perawatan" tidak dihitung sebagai perbaikan.
        DB::table('maintenance')->insert(['tanggal' => '2026-01-05', 'jenis_aset' => 'Printer', 'serial' => 'snp-count', 'kegiatan' => 'Perawatan', 'nama_aset' => 'PERPUS']);

        $this->sebagaiAdmin();

        $this->get('/evaluasi/printer')
            ->assertOk()
            ->assertSee('2 kali')
            ->assertSee('Jumlah perbaikan perlu diperhatikan.');
    }

    public function test_printer_tanpa_serial_perbaikan_tidak_bisa_dihitung(): void
    {
        $this->printer(['serial' => '', 'serial_public' => '']);

        $this->get('/evaluasi/printer')->assertOk()->assertSee('Riwayat perbaikan belum dapat dihitung.');
    }

    public function test_tautan_evaluasi_tampil_di_halaman_komputer_dan_printer(): void
    {
        $this->get('/komputer')->assertOk()->assertSee(route('evaluasi.komputer'), false);
        $this->get('/printer')->assertOk()->assertSee(route('evaluasi.printer'), false);
    }
}

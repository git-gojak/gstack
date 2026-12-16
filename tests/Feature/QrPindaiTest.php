<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class QrPindaiTest extends TestCase
{
    private const KOMPUTER = '11111111-1111-1111-1111-111111111111';

    private const PRINTER = '22222222-2222-2222-2222-222222222222';

    private const KOMPUTER_ARSIP = '33333333-3333-3333-3333-333333333333';

    protected function setUp(): void
    {
        parent::setUp();
        config(['glaravel.neon_auth_url' => 'https://auth.test']);
        Http::preventStrayRequests();

        DB::statement('drop view if exists computers_public_data');
        DB::statement('drop view if exists printers_public_data');
        DB::statement('drop view if exists maintenance_public_data');
        foreach (['maintenance', 'computers', 'printers', 'users'] as $tabel) {
            Schema::dropIfExists($tabel);
        }

        Schema::create('users', function (Blueprint $table) {
            foreach (['id', 'auth_user_id', 'nama', 'email', 'role'] as $kolom) {
                $table->string($kolom);
            }
            $table->boolean('is_active');
        });
        DB::table('users')->insert(['id' => 'u1', 'auth_user_id' => 'a1', 'nama' => 'Admin Uji', 'email' => 'admin@contoh.test', 'role' => 'Admin', 'is_active' => true]);

        Schema::create('computers', function (Blueprint $table) {
            foreach (['id', 'komputer', 'komputer_public', 'merek', 'model', 'serial', 'serial_public', 'pengguna', 'tahun', 'cpu', 'core', 'thread', 'ram', 'storage', 'gpu', 'os', 'status'] as $kolom) {
                $table->string($kolom)->nullable();
            }
        });
        // Sama seperti tampilan publik sesungguhnya: perangkat arsip tidak ikut muncul.
        DB::statement("create view computers_public_data as select id, komputer_public as komputer, merek, model, serial_public as serial, pengguna, tahun, cpu, core, thread, ram, storage, gpu, os, status from computers where lower(status) <> 'arsip'");
        DB::table('computers')->insert([
            ['id' => self::KOMPUTER, 'komputer' => 'PC-SATU', 'komputer_public' => 'PC***SATU', 'merek' => 'Dell', 'model' => 'Optiplex', 'serial' => 'SNK1', 'serial_public' => '****', 'pengguna' => 'Budi', 'status' => 'Aktif'],
            ['id' => self::KOMPUTER_ARSIP, 'komputer' => 'PC-LAMA', 'komputer_public' => 'PC***LAMA', 'merek' => null, 'model' => null, 'serial' => 'SNK9', 'serial_public' => '****', 'pengguna' => null, 'status' => 'Arsip'],
        ]);

        Schema::create('printers', function (Blueprint $table) {
            foreach (['id', 'serial', 'serial_public', 'unit', 'merek', 'model', 'tinta', 'ftp', 'status'] as $kolom) {
                $table->string($kolom)->nullable();
            }
        });
        DB::statement("create view printers_public_data as select id, serial_public as serial, unit, merek, model, tinta, ftp, status from printers where lower(status) <> 'arsip'");
        DB::table('printers')->insert(['id' => self::PRINTER, 'serial' => 'SNP1', 'serial_public' => '****', 'unit' => 'PERPUS', 'merek' => 'Epson', 'model' => 'L3210', 'status' => 'Aktif']);

        Schema::create('maintenance', function (Blueprint $table) {
            foreach (['tanggal', 'jenis_aset', 'nama_aset', 'nama_aset_public', 'serial', 'serial_public', 'computer_id', 'printer_id', 'kegiatan', 'kondisi', 'keterangan', 'refill', 'teknisi', 'jadwal', 'created_by', 'created_at'] as $kolom) {
                $table->string($kolom)->nullable();
            }
        });
        DB::statement('create view maintenance_public_data as select tanggal, jenis_aset, nama_aset_public as nama_aset, serial_public as serial, computer_id, printer_id, kegiatan, kondisi, keterangan, teknisi, jadwal, created_at from maintenance');
        DB::table('maintenance')->insert([
            'tanggal' => '2026-08-01', 'jenis_aset' => 'komputer', 'nama_aset' => 'PC-SATU', 'nama_aset_public' => 'PC***SATU',
            'serial' => 'SNK1', 'serial_public' => '****', 'computer_id' => self::KOMPUTER, 'kegiatan' => 'Perawatan',
            'kondisi' => 'Baik', 'keterangan' => 'Bersihkan debu', 'teknisi' => 'Teknisi', 'created_at' => '2026-08-01 10:00:00',
        ]);
    }

    private function sebagaiAdmin(): void
    {
        Http::fake(['https://auth.test/get-session' => Http::response(['user' => ['id' => 'a1']])]);
        $this->withSession(['admin' => ['id' => 'a1', 'nama' => 'Admin Uji', 'email' => 'admin@contoh.test', 'neon' => 'session_token=abc']]);
    }

    public function test_halaman_pindai_terbuka_untuk_siapa_saja(): void
    {
        $this->get('/qr')->assertOk()->assertSee('Pindai QR Perangkat');
    }

    public function test_pengunjung_melihat_data_tersamar_dan_riwayat_tanpa_tombol_catat(): void
    {
        $respons = $this->get('/qr/SNK1');

        $respons->assertOk()
            ->assertSee('PC***SATU')
            ->assertDontSee('PC-SATU', false)
            ->assertSee('****')
            ->assertSee('Bersihkan debu')
            ->assertDontSee('Catat Maintenance');
    }

    public function test_admin_melihat_data_penuh_dan_tombol_catat(): void
    {
        $this->sebagaiAdmin();

        $this->get('/qr/SNK1')
            ->assertOk()
            ->assertSee('PC-SATU')
            ->assertSee('Budi')
            ->assertSee('Catat Maintenance')
            ->assertSee(route('maintenance.catat', ['pilih' => 'komputer:'.self::KOMPUTER]), false);
    }

    public function test_pencarian_tidak_peka_huruf_besar_kecil_dan_spasi(): void
    {
        $this->get('/qr/'.rawurlencode('  snk1  '))->assertOk()->assertSee('PC***SATU');
    }

    public function test_printer_ditemukan(): void
    {
        $this->sebagaiAdmin();

        $this->get('/qr/SNP1')->assertOk()->assertSee('PERPUS')->assertSee('Epson');
    }

    public function test_serial_tidak_ditemukan(): void
    {
        $this->get('/qr/TIDAK-ADA')->assertOk()->assertSee('tidak ditemukan');
    }

    public function test_perangkat_arsip_tidak_punya_tombol_catat_maintenance(): void
    {
        $this->sebagaiAdmin();

        $this->get('/qr/SNK9')->assertOk()->assertSee('Arsip')->assertDontSee('Catat Maintenance');
    }

    public function test_pengunjung_memindai_perangkat_arsip_dianggap_tidak_ditemukan(): void
    {
        // Sama seperti daftar komputer: pengunjung tidak melihat perangkat arsip sama sekali.
        $this->get('/qr/SNK9')->assertOk()->assertSee('tidak ditemukan');
    }

    public function test_komputer_diutamakan_dari_printer_untuk_serial_yang_sama(): void
    {
        DB::table('printers')->insert(['id' => (string) Str::uuid(), 'serial' => 'SNK1', 'serial_public' => '****', 'unit' => 'BUKAN-INI', 'status' => 'Aktif']);

        $this->get('/qr/SNK1')->assertOk()->assertSee('PC***SATU')->assertDontSee('BUKAN-INI');
    }

    public function test_formulir_catat_maintenance_sudah_memilih_perangkat_dari_qr(): void
    {
        $this->sebagaiAdmin();

        $respons = $this->get(route('maintenance.catat', ['pilih' => 'komputer:'.self::KOMPUTER]));

        $respons->assertOk()
            ->assertSee('Perangkat dari pindai QR sudah dipilih')
            ->assertSee('value="komputer:'.self::KOMPUTER.'" class="size-4 shrink-0 accent-(--primary)" checked', false);
    }

    public function test_simpan_dari_qr_kembali_ke_halaman_pindai(): void
    {
        $this->sebagaiAdmin();

        $this->post('/maintenance/catat', [
            'perangkat' => 'komputer:'.self::KOMPUTER, 'tanggal' => '2026-08-31', 'kegiatan' => 'Perawatan',
            'keterangan' => 'Ganti pasta', 'kondisi' => 'Baik', 'refill' => 'T', 'teknisi' => 'Teknisi', 'dari_qr' => '1',
        ])->assertRedirect('/qr');
    }

    public function test_simpan_biasa_tetap_kembali_ke_daftar_riwayat(): void
    {
        $this->sebagaiAdmin();

        $this->post('/maintenance/catat', [
            'perangkat' => 'komputer:'.self::KOMPUTER, 'tanggal' => '2026-08-31', 'kegiatan' => 'Perawatan',
            'keterangan' => 'Ganti pasta', 'kondisi' => 'Baik', 'refill' => 'T', 'teknisi' => 'Teknisi',
        ])->assertRedirect('/maintenance');
    }
}

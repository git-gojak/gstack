<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class HardwareScanTest extends TestCase
{
    private const KOMPUTER = '11111111-1111-1111-1111-111111111111';

    protected function setUp(): void
    {
        parent::setUp();
        config(['glaravel.neon_auth_url' => 'https://auth.test']);
        Http::preventStrayRequests();

        foreach (['scan_history', 'maintenance', 'computers', 'users'] as $tabel) {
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
            foreach (['id', 'komputer', 'merek', 'model', 'serial', 'pengguna', 'cpu', 'ram', 'storage', 'gpu', 'os', 'status', 'perubahan', 'created_by', 'updated_by'] as $kolom) {
                $table->string($kolom)->nullable();
            }
            foreach (['tahun', 'core', 'thread'] as $kolom) {
                $table->integer($kolom)->nullable();
            }
            $table->timestamp('scan_terakhir')->nullable();
        });
        DB::table('computers')->insert([
            'id' => self::KOMPUTER, 'komputer' => 'PC-SATU', 'merek' => 'Dell', 'model' => 'Optiplex',
            'serial' => 'SNK1', 'pengguna' => 'Budi', 'cpu' => 'Intel i5', 'ram' => '8 GB', 'storage' => '256 GB SSD',
            'gpu' => '-', 'os' => 'Windows 10', 'status' => 'Aktif', 'tahun' => 2020, 'core' => 4, 'thread' => 8,
        ]);

        Schema::create('maintenance', function (Blueprint $table) {
            foreach (['legacy_id', 'jenis_aset', 'nama_aset', 'serial', 'computer_id', 'kegiatan', 'kondisi', 'keterangan', 'teknisi', 'created_by'] as $kolom) {
                $table->string($kolom)->nullable();
            }
            $table->date('tanggal')->nullable();
        });

        Schema::create('scan_history', function (Blueprint $table) {
            foreach (['scan_id', 'computer_id', 'serial', 'scanned_by', 'previous_data', 'scanned_data', 'changes'] as $kolom) {
                $table->text($kolom)->nullable();
            }
            $table->timestamp('scanned_at')->nullable();
        });
    }

    private function sebagaiAdmin(): void
    {
        Http::fake(['https://auth.test/get-session' => Http::response(['user' => ['id' => 'a1']])]);
        $this->withSession(['admin' => ['id' => 'a1', 'nama' => 'Admin Uji', 'email' => 'admin@contoh.test', 'neon' => 'session_token=abc']]);
    }

    private function isianDasar(array $override = []): array
    {
        return array_merge([
            'scan_id' => (string) Str::uuid(),
            'serial' => 'SNK1',
            'komputer' => 'PC-SATU',
            'merek' => 'Dell',
            'model' => 'Optiplex',
            'cpu' => 'Intel i5',
            'core' => '4',
            'thread' => '8',
            'ram' => '8 GB',
            'storage' => '256 GB SSD',
            'gpu' => '-',
            'os' => 'Windows 10',
            'pengguna' => 'Budi',
            'scan_terakhir' => '2026-12-17 10:00:00',
        ], $override);
    }

    public function test_bukan_admin_tidak_bisa_membuka_halaman_scan(): void
    {
        $this->get('/perangkat/scan')->assertRedirect(route('login'));
    }

    public function test_bukan_admin_tidak_bisa_menyimpan(): void
    {
        $this->post('/hardware-scan', $this->isianDasar())->assertRedirect(route('login'));
    }

    public function test_admin_bisa_membuka_halaman_scan(): void
    {
        $this->sebagaiAdmin();

        $this->get('/perangkat/scan')->assertOk()->assertSee('Scan Perangkat');
    }

    public function test_cek_serial_mengembalikan_data_lama(): void
    {
        $this->sebagaiAdmin();

        $this->getJson('/hardware-scan/cek/SNK1')
            ->assertOk()
            ->assertJson(['ada' => true])
            ->assertJsonPath('komputer.komputer', 'PC-SATU');
    }

    public function test_cek_serial_baru_tidak_ditemukan(): void
    {
        $this->sebagaiAdmin();

        $this->getJson('/hardware-scan/cek/TIDAK-ADA')->assertOk()->assertJson(['ada' => false, 'komputer' => null]);
    }

    public function test_tanpa_perubahan_status_tidak_berubah(): void
    {
        $this->sebagaiAdmin();

        $this->post('/hardware-scan', $this->isianDasar())->assertRedirect(route('hardware-scan.index'));

        $komputer = DB::table('computers')->where('id', self::KOMPUTER)->first();
        $this->assertSame('Aktif', $komputer->status);
        $this->assertSame(1, DB::table('scan_history')->count());
        $this->assertSame(1, DB::table('maintenance')->where('kegiatan', 'Perawatan')->where('kondisi', 'Baik')->count());
    }

    public function test_ada_perubahan_spesifikasi_menyimpan_status_ada_perubahan(): void
    {
        // PRD bagian 9: aplikasi lama menampilkan "Ada Perubahan" tapi tidak pernah
        // menyimpannya. Di sini status harus benar-benar tersimpan.
        $this->sebagaiAdmin();

        $this->post('/hardware-scan', $this->isianDasar(['ram' => '16 GB']))
            ->assertRedirect(route('hardware-scan.index'));

        $komputer = DB::table('computers')->where('id', self::KOMPUTER)->first();
        $this->assertSame('Ada Perubahan', $komputer->status);
        $this->assertSame('16 GB', $komputer->ram);
    }

    public function test_status_arsip_dipertahankan_walau_ada_perubahan(): void
    {
        DB::table('computers')->where('id', self::KOMPUTER)->update(['status' => 'Arsip']);
        $this->sebagaiAdmin();

        $this->post('/hardware-scan', $this->isianDasar(['ram' => '32 GB']))
            ->assertRedirect(route('hardware-scan.index'));

        $komputer = DB::table('computers')->where('id', self::KOMPUTER)->first();
        $this->assertSame('Arsip', $komputer->status);
    }

    public function test_scan_id_yang_sama_ditolak(): void
    {
        $this->sebagaiAdmin();
        $isian = $this->isianDasar();

        $this->post('/hardware-scan', $isian)->assertRedirect(route('hardware-scan.index'));
        $this->post('/hardware-scan', $isian)->assertSessionHasErrors('scan_id');

        $this->assertSame(1, DB::table('scan_history')->count());
    }

    public function test_komputer_baru_wajib_isi_tahun_dan_pengguna(): void
    {
        $this->sebagaiAdmin();

        $this->post('/hardware-scan', $this->isianDasar(['serial' => 'SNBARU', 'pengguna' => '']))
            ->assertSessionHasErrors('pengguna');

        $this->assertSame(0, DB::table('computers')->where('serial', 'SNBARU')->count());
    }

    public function test_komputer_baru_tersimpan_dengan_status_aktif(): void
    {
        $this->sebagaiAdmin();

        $this->post('/hardware-scan', $this->isianDasar(['serial' => 'SNBARU', 'komputer' => 'PC-BARU', 'pengguna' => 'Siti', 'tahun' => '2026']))
            ->assertRedirect(route('hardware-scan.index'));

        $komputer = DB::table('computers')->where('serial', 'SNBARU')->first();
        $this->assertNotNull($komputer);
        $this->assertSame('Aktif', $komputer->status);
        $this->assertSame('Komputer baru', $komputer->perubahan);
        $this->assertSame(2026, (int) $komputer->tahun);
    }

    public function test_pengguna_wajib_diisi_untuk_komputer_lama(): void
    {
        $this->sebagaiAdmin();

        $this->post('/hardware-scan', $this->isianDasar(['pengguna' => '']))->assertSessionHasErrors('pengguna');
    }
}

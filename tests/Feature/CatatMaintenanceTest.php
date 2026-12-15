<?php

namespace Tests\Feature;

use App\Services\CatatMaintenanceService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CatatMaintenanceTest extends TestCase
{
    private const KOMPUTER = '11111111-1111-1111-1111-111111111111';

    private const PRINTER = '22222222-2222-2222-2222-222222222222';

    private const ARSIP = '33333333-3333-3333-3333-333333333333';

    protected function setUp(): void
    {
        parent::setUp();
        config(['glaravel.neon_auth_url' => 'https://auth.test']);
        Http::preventStrayRequests();

        // Tiruan tabel database lama.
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
        Schema::create('computers', function (Blueprint $table) {
            foreach (['id', 'komputer', 'pengguna', 'serial', 'status'] as $kolom) {
                $table->string($kolom);
            }
        });
        Schema::create('printers', function (Blueprint $table) {
            foreach (['id', 'unit', 'merek', 'model', 'serial', 'status'] as $kolom) {
                $table->string($kolom);
            }
        });
        Schema::create('maintenance', function (Blueprint $table) {
            foreach (['tanggal', 'jenis_aset', 'nama_aset', 'serial', 'computer_id', 'printer_id', 'kegiatan', 'kondisi', 'keterangan', 'refill', 'teknisi', 'jadwal', 'created_by'] as $kolom) {
                $table->string($kolom)->nullable();
            }
        });

        DB::table('users')->insert(['id' => 'u1', 'auth_user_id' => 'a1', 'nama' => 'Admin Uji', 'email' => 'admin@contoh.test', 'role' => 'Admin', 'is_active' => true]);
        DB::table('computers')->insert([
            ['id' => self::KOMPUTER, 'komputer' => 'PC-SATU', 'pengguna' => 'BAA-Budi', 'serial' => 'SNK1', 'status' => 'Aktif'],
            ['id' => self::ARSIP, 'komputer' => 'PC-LAMA', 'pengguna' => 'BAA-Lama', 'serial' => 'SNK9', 'status' => 'Arsip'],
        ]);
        DB::table('printers')->insert(['id' => self::PRINTER, 'unit' => 'PERPUS', 'merek' => 'Epson', 'model' => 'L3210', 'serial' => 'SNP1', 'status' => 'Aktif']);
    }

    private function sebagaiAdmin(): void
    {
        Http::fake(['https://auth.test/get-session' => Http::response(['user' => ['id' => 'a1']])]);
        $this->withSession(['admin' => ['id' => 'a1', 'nama' => 'Admin Uji', 'email' => 'admin@contoh.test', 'neon' => 'session_token=abc']]);
    }

    private function isian(array $ganti = []): array
    {
        return [
            'perangkat' => 'komputer:'.self::KOMPUTER, 'tanggal' => '2026-08-31', 'kegiatan' => 'Perawatan',
            'keterangan' => 'Bersihkan debu', 'kondisi' => 'Baik', 'refill' => 'T', 'teknisi' => 'Teknisi',
            ...$ganti,
        ];
    }

    public function test_pengunjung_tidak_bisa_membuka_atau_menyimpan(): void
    {
        $this->get('/maintenance/catat')->assertRedirect('/login');
        $this->post('/maintenance/catat', $this->isian())->assertRedirect('/login');

        $this->assertSame(0, DB::table('maintenance')->count());
    }

    public function test_formulir_hanya_menawarkan_perangkat_aktif(): void
    {
        $this->sebagaiAdmin();

        $this->get('/maintenance/catat')
            ->assertOk()
            ->assertSee('PC-SATU')
            ->assertSee('PERPUS')
            ->assertDontSee('PC-LAMA');
    }

    public function test_perawatan_komputer_tersimpan_dengan_jadwal(): void
    {
        $this->sebagaiAdmin();

        $this->post('/maintenance/catat', $this->isian())
            ->assertRedirect('/maintenance')
            ->assertSessionHas('pesan', 'Catatan PC-SATU tersimpan. Jadwal berikutnya 28 Feb 2027.');

        $catatan = (array) DB::table('maintenance')->sole();
        $this->assertSame([
            'tanggal' => '2026-08-31', 'jenis_aset' => 'komputer', 'nama_aset' => 'PC-SATU', 'serial' => 'SNK1',
            'computer_id' => self::KOMPUTER, 'printer_id' => null, 'kegiatan' => 'Perawatan', 'kondisi' => 'Baik',
            'keterangan' => 'Bersihkan debu', 'refill' => 'T', 'teknisi' => 'Teknisi', 'jadwal' => '2027-02-28',
            'created_by' => 'u1',
        ], $catatan);
    }

    public function test_perbaikan_printer_diberi_jenis_kerusakan_tanpa_jadwal(): void
    {
        $this->sebagaiAdmin();

        $this->post('/maintenance/catat', $this->isian([
            'perangkat' => 'printer:'.self::PRINTER, 'kegiatan' => 'Perbaikan', 'kerusakan' => 'Hardware',
            'keterangan' => 'Ganti roller', 'refill' => 'Y', 'teknisi' => 'Vendor',
        ]))->assertRedirect('/maintenance');

        $catatan = DB::table('maintenance')->sole();
        $this->assertSame('PERPUS', $catatan->nama_aset);
        $this->assertSame(self::PRINTER, $catatan->printer_id);
        $this->assertSame('Hardware — Ganti roller', $catatan->keterangan);
        $this->assertNull($catatan->jadwal);
    }

    /** @return array<string, array{array<string, string>, string}> */
    public static function isianSalah(): array
    {
        return [
            'tanpa jenis kerusakan' => [['kegiatan' => 'Perbaikan'], 'kerusakan'],
            'tanpa keterangan' => [['keterangan' => ''], 'keterangan'],
            'kondisi asing' => [['kondisi' => 'Hancur'], 'kondisi'],
            'perangkat arsip' => [['perangkat' => 'komputer:'.self::ARSIP], 'perangkat'],
            'perangkat asal' => [['perangkat' => 'komputer:1 or 1=1'], 'perangkat'],
            'tanggal salah' => [['tanggal' => '31-08-2026'], 'tanggal'],
        ];
    }

    #[DataProvider('isianSalah')]
    public function test_isian_salah_tidak_disimpan(array $ganti, string $kolom): void
    {
        $this->sebagaiAdmin();

        $this->post('/maintenance/catat', $this->isian($ganti))->assertSessionHasErrors($kolom);

        $this->assertSame(0, DB::table('maintenance')->count());
    }

    public function test_jadwal_berikutnya(): void
    {
        $catat = new CatatMaintenanceService;

        $this->assertSame('2027-02-28', $catat->jadwal('komputer', 'Perawatan', '2026-08-31'));
        $this->assertSame('2026-02-28', $catat->jadwal('printer', 'Perawatan', '2025-11-30'));
        $this->assertNull($catat->jadwal('printer', 'Perbaikan', '2025-11-30'));
    }
}

<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class KelolaPrinterTest extends TestCase
{
    private const AKTIF = '11111111-1111-1111-1111-111111111111';

    private const ARSIP = '22222222-2222-2222-2222-222222222222';

    protected function setUp(): void
    {
        parent::setUp();
        config(['glaravel.neon_auth_url' => 'https://auth.test']);
        Http::preventStrayRequests();

        // Tiruan tabel database lama.
        DB::statement('drop view if exists printers_public_data');
        Schema::dropIfExists('printers');
        Schema::create('printers', function (Blueprint $table) {
            foreach (['id', 'serial', 'serial_public', 'unit', 'merek', 'model', 'tinta', 'ftp', 'status', 'archived_at', 'archived_by', 'created_by', 'updated_by'] as $kolom) {
                $table->string($kolom)->nullable();
            }
        });
        DB::statement("create view printers_public_data as select id, serial_public as serial, unit, merek, model, tinta, ftp, status from printers where lower(status) <> 'arsip'");
        DB::table('printers')->insert(['id' => self::AKTIF, 'serial' => 'SNP1', 'serial_public' => '****', 'unit' => 'PERPUS', 'merek' => 'Epson', 'model' => 'L3210', 'tinta' => '003', 'ftp' => '2021-01-20', 'status' => 'Aktif']);
        DB::table('printers')->insert(['id' => self::ARSIP, 'serial' => 'SNP9', 'serial_public' => '****', 'unit' => 'LAMA', 'status' => 'Arsip']);

        Schema::dropIfExists('users');
        Schema::create('users', function (Blueprint $table) {
            foreach (['id', 'auth_user_id', 'nama', 'email', 'role'] as $kolom) {
                $table->string($kolom);
            }
            $table->boolean('is_active');
        });
        DB::table('users')->insert(['id' => 'u1', 'auth_user_id' => 'a1', 'nama' => 'Admin Uji', 'email' => 'admin@contoh.test', 'role' => 'Admin', 'is_active' => true]);
    }

    private function sebagaiAdmin(): void
    {
        Http::fake(['https://auth.test/get-session' => Http::response(['user' => ['id' => 'a1']])]);
        $this->withSession(['admin' => ['id' => 'a1', 'nama' => 'Admin Uji', 'email' => 'admin@contoh.test', 'neon' => 'session_token=abc']]);
    }

    public function test_pengunjung_tidak_melihat_atau_memakai_tombol_kelola(): void
    {
        $this->get('/printer')->assertOk()->assertDontSee('Tambah')->assertDontSee('Arsipkan')->assertDontSee(self::AKTIF);

        $this->get('/printer/tambah')->assertRedirect('/login');
        $this->get('/printer/'.self::AKTIF.'/ubah')->assertRedirect('/login');
        $this->post('/printer', ['serial' => 'S'])->assertRedirect('/login');
        $this->put('/printer/'.self::AKTIF, ['unit' => 'X'])->assertRedirect('/login');
        $this->post('/printer/'.self::AKTIF.'/arsip')->assertRedirect('/login');
        $this->post('/printer/'.self::ARSIP.'/aktifkan')->assertRedirect('/login');

        $this->assertSame(2, DB::table('printers')->count());
        $this->assertSame('Aktif', DB::table('printers')->where('id', self::AKTIF)->value('status'));
    }

    public function test_admin_melihat_tombol_sesuai_status(): void
    {
        $this->sebagaiAdmin();

        $this->get('/printer')->assertSee('Tambah')->assertSee('Ubah printer SNP1')->assertSee('Arsipkan printer SNP1');
        $this->get('/printer?arsip=1')->assertSee('Aktifkan lagi printer SNP9');
    }

    public function test_tambah_printer(): void
    {
        $this->sebagaiAdmin();

        $this->post('/printer', ['serial' => ' SNP2 ', 'unit' => 'BAA', 'ftp' => '2024-05-01', 'merek' => ''])
            ->assertRedirect('/printer')
            ->assertSessionHas('pesan', 'Printer SNP2 ditambahkan.');

        $baru = DB::table('printers')->where('serial', 'SNP2')->sole();
        $this->assertSame('BAA', $baru->unit);
        $this->assertSame('2024-05-01', $baru->ftp);
        $this->assertSame('Aktif', $baru->status);
        $this->assertSame('u1', $baru->created_by);
        $this->assertNull($baru->merek);
    }

    /** @return array<string, array{array<string, string>, string}> */
    public static function isianSalah(): array
    {
        return [
            'tanpa serial' => [['serial' => ''], 'serial'],
            'serial sudah dipakai' => [['serial' => 'SNP1'], 'serial'],
            'serial arsip sudah dipakai' => [['serial' => 'SNP9'], 'serial'],
            'tanggal FTP salah' => [['ftp' => '20-01-2021'], 'ftp'],
            'tanggal FTP di masa depan' => [['ftp' => '2999-01-01'], 'ftp'],
            'tanggal FTP terlalu lama' => [['ftp' => '1900-01-01'], 'ftp'],
            'teks terlalu panjang' => [['unit' => str_repeat('a', 101)], 'unit'],
        ];
    }

    #[DataProvider('isianSalah')]
    public function test_isian_salah_tidak_disimpan(array $ganti, string $kolom): void
    {
        $this->sebagaiAdmin();

        $this->post('/printer', [...['serial' => 'SNP2'], ...$ganti])->assertSessionHasErrors($kolom);

        $this->assertSame(2, DB::table('printers')->count());
    }

    public function test_ubah_printer_tidak_mengganti_serial(): void
    {
        $this->sebagaiAdmin();

        $this->get('/printer/'.self::AKTIF.'/ubah')->assertOk()->assertSee('SNP1')->assertSee('Serial tidak bisa diubah.');

        $this->put('/printer/'.self::AKTIF, ['serial' => 'DIUBAH', 'unit' => 'BAK', 'tinta' => '664'])
            ->assertRedirect('/printer')
            ->assertSessionHas('pesan', 'Printer SNP1 diperbarui.');

        $baris = DB::table('printers')->where('id', self::AKTIF)->sole();
        $this->assertSame('SNP1', $baris->serial);
        $this->assertSame('BAK', $baris->unit);
        $this->assertSame('664', $baris->tinta);
        $this->assertSame('u1', $baris->updated_by);
    }

    public function test_printer_arsip_tidak_bisa_diubah(): void
    {
        $this->sebagaiAdmin();

        $this->get('/printer/'.self::ARSIP.'/ubah')->assertNotFound();
        $this->put('/printer/'.self::ARSIP, ['unit' => 'X'])->assertNotFound();
        $this->get('/printer/tidak-valid/ubah')->assertNotFound();

        $this->assertSame('LAMA', DB::table('printers')->where('id', self::ARSIP)->value('unit'));
    }

    public function test_arsip_dan_aktifkan_lagi_tanpa_menghapus(): void
    {
        $this->sebagaiAdmin();

        $this->post('/printer/'.self::AKTIF.'/arsip')->assertSessionHas('pesan', 'Printer SNP1 diarsipkan.');
        $baris = DB::table('printers')->where('id', self::AKTIF)->sole();
        $this->assertSame('Arsip', $baris->status);
        $this->assertNotNull($baris->archived_at);
        $this->assertSame('u1', $baris->archived_by);

        // Ketuk dua kali: tidak ada perubahan lagi.
        $this->post('/printer/'.self::AKTIF.'/arsip')->assertSessionHas('pesan', 'Printer SNP1 sudah diarsipkan.');

        $this->post('/printer/'.self::AKTIF.'/aktifkan')->assertSessionHas('pesan', 'Printer SNP1 diaktifkan lagi.');
        $baris = DB::table('printers')->where('id', self::AKTIF)->sole();
        $this->assertSame('Aktif', $baris->status);
        $this->assertNull($baris->archived_at);

        $this->assertSame(2, DB::table('printers')->count());
    }

    public function test_tidak_ada_route_hapus(): void
    {
        $this->sebagaiAdmin();

        $this->delete('/printer/'.self::AKTIF)->assertStatus(405);
        $this->assertSame(2, DB::table('printers')->count());
    }
}

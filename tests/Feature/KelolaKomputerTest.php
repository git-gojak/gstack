<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class KelolaKomputerTest extends TestCase
{
    private const AKTIF = '11111111-1111-1111-1111-111111111111';

    private const ARSIP = '22222222-2222-2222-2222-222222222222';

    protected function setUp(): void
    {
        parent::setUp();
        config(['glaravel.neon_auth_url' => 'https://auth.test']);
        Http::preventStrayRequests();

        // Tiruan tabel database lama.
        DB::statement('drop view if exists computers_public_data');
        Schema::dropIfExists('computers');
        Schema::create('computers', function (Blueprint $table) {
            foreach (['id', 'komputer', 'komputer_public', 'merek', 'model', 'serial', 'serial_public', 'tahun', 'pengguna', 'pengguna_public', 'cpu', 'core', 'thread', 'ram', 'storage', 'gpu', 'os', 'scan_terakhir', 'perubahan', 'status', 'archived_at', 'archived_by', 'created_by', 'updated_by'] as $kolom) {
                $table->string($kolom)->nullable();
            }
        });
        DB::statement("create view computers_public_data as select id, tahun, komputer_public as komputer, merek, model, serial_public as serial, cpu, core, thread, ram, storage, gpu, os, pengguna_public as pengguna, scan_terakhir, perubahan, status from computers where lower(status) <> 'arsip'");
        DB::table('computers')->insert(['id' => self::AKTIF, 'komputer' => 'PC-SATU', 'komputer_public' => 'PC***SATU', 'serial' => 'SNK1', 'serial_public' => '****', 'merek' => 'Dell', 'pengguna' => 'BAA-Budi', 'pengguna_public' => 'BAA-****', 'status' => 'Aktif']);
        DB::table('computers')->insert(['id' => self::ARSIP, 'komputer' => 'PC-LAMA', 'komputer_public' => 'PC***LAMA', 'serial' => 'SNK9', 'serial_public' => '****', 'status' => 'Arsip']);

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
        $this->get('/komputer')->assertOk()->assertDontSee('Tambah')->assertDontSee('Arsipkan')->assertDontSee(self::AKTIF);

        $this->get('/komputer/tambah')->assertRedirect('/login');
        $this->get('/komputer/'.self::AKTIF.'/ubah')->assertRedirect('/login');
        $this->post('/komputer', ['komputer' => 'X', 'serial' => 'S'])->assertRedirect('/login');
        $this->put('/komputer/'.self::AKTIF, ['komputer' => 'X'])->assertRedirect('/login');
        $this->post('/komputer/'.self::AKTIF.'/arsip')->assertRedirect('/login');
        $this->post('/komputer/'.self::ARSIP.'/aktifkan')->assertRedirect('/login');

        $this->assertSame(2, DB::table('computers')->count());
        $this->assertSame('Aktif', DB::table('computers')->where('id', self::AKTIF)->value('status'));
    }

    public function test_admin_melihat_tombol_sesuai_status(): void
    {
        $this->sebagaiAdmin();

        $this->get('/komputer')->assertSee('Tambah')->assertSee('Ubah PC-SATU')->assertSee('Arsipkan PC-SATU');
        $this->get('/komputer?arsip=1')->assertSee('Aktifkan lagi PC-LAMA');
    }

    public function test_tambah_komputer(): void
    {
        $this->sebagaiAdmin();

        $this->post('/komputer', ['komputer' => ' PC-BARU ', 'serial' => 'SNK2', 'tahun' => '2024', 'core' => '4', 'merek' => '', 'cpu' => 'Intel i5'])
            ->assertRedirect('/komputer')
            ->assertSessionHas('pesan', 'Komputer PC-BARU ditambahkan.');

        $baru = DB::table('computers')->where('serial', 'SNK2')->sole();
        $this->assertSame('PC-BARU', $baru->komputer);
        $this->assertSame('Aktif', $baru->status);
        $this->assertSame('u1', $baru->created_by);
        $this->assertNull($baru->merek);
    }

    /** @return array<string, array{array<string, string>, string}> */
    public static function isianSalah(): array
    {
        return [
            'tanpa nama' => [['komputer' => ''], 'komputer'],
            'tanpa serial' => [['serial' => ''], 'serial'],
            'serial sudah dipakai' => [['serial' => 'SNK1'], 'serial'],
            'serial arsip sudah dipakai' => [['serial' => 'SNK9'], 'serial'],
            'tahun bukan angka' => [['tahun' => 'abc'], 'tahun'],
            'tahun tidak masuk akal' => [['tahun' => '1500'], 'tahun'],
            'core negatif' => [['core' => '-1'], 'core'],
            'teks terlalu panjang' => [['cpu' => str_repeat('a', 201)], 'cpu'],
        ];
    }

    #[DataProvider('isianSalah')]
    public function test_isian_salah_tidak_disimpan(array $ganti, string $kolom): void
    {
        $this->sebagaiAdmin();

        $this->post('/komputer', [...['komputer' => 'PC-BARU', 'serial' => 'SNK2'], ...$ganti])->assertSessionHasErrors($kolom);

        $this->assertSame(2, DB::table('computers')->count());
    }

    public function test_ubah_komputer_tidak_mengganti_serial(): void
    {
        $this->sebagaiAdmin();

        $this->get('/komputer/'.self::AKTIF.'/ubah')->assertOk()->assertSee('SNK1')->assertSee('Serial tidak bisa diubah.');

        $this->put('/komputer/'.self::AKTIF, ['komputer' => 'PC-SATU-B', 'serial' => 'DIUBAH', 'cpu' => 'Intel i7'])
            ->assertRedirect('/komputer')
            ->assertSessionHas('pesan', 'Komputer PC-SATU-B diperbarui.');

        $baris = DB::table('computers')->where('id', self::AKTIF)->sole();
        $this->assertSame('PC-SATU-B', $baris->komputer);
        $this->assertSame('SNK1', $baris->serial);
        $this->assertSame('Intel i7', $baris->cpu);
        $this->assertSame('u1', $baris->updated_by);
    }

    public function test_komputer_arsip_tidak_bisa_diubah(): void
    {
        $this->sebagaiAdmin();

        $this->get('/komputer/'.self::ARSIP.'/ubah')->assertNotFound();
        $this->put('/komputer/'.self::ARSIP, ['komputer' => 'X'])->assertNotFound();
        $this->get('/komputer/tidak-valid/ubah')->assertNotFound();

        $this->assertSame('PC-LAMA', DB::table('computers')->where('id', self::ARSIP)->value('komputer'));
    }

    public function test_arsip_dan_aktifkan_lagi_tanpa_menghapus(): void
    {
        $this->sebagaiAdmin();

        $this->post('/komputer/'.self::AKTIF.'/arsip')->assertSessionHas('pesan', 'Komputer PC-SATU diarsipkan.');
        $baris = DB::table('computers')->where('id', self::AKTIF)->sole();
        $this->assertSame('Arsip', $baris->status);
        $this->assertNotNull($baris->archived_at);
        $this->assertSame('u1', $baris->archived_by);

        // Ketuk dua kali: tidak ada perubahan lagi.
        $this->post('/komputer/'.self::AKTIF.'/arsip')->assertSessionHas('pesan', 'Komputer PC-SATU sudah diarsipkan.');

        $this->post('/komputer/'.self::AKTIF.'/aktifkan')->assertSessionHas('pesan', 'Komputer PC-SATU diaktifkan lagi.');
        $baris = DB::table('computers')->where('id', self::AKTIF)->sole();
        $this->assertSame('Aktif', $baris->status);
        $this->assertNull($baris->archived_at);

        $this->assertSame(2, DB::table('computers')->count());
    }

    public function test_tidak_ada_route_hapus(): void
    {
        $this->sebagaiAdmin();

        $this->delete('/komputer/'.self::AKTIF)->assertStatus(405);
        $this->assertSame(2, DB::table('computers')->count());
    }
}

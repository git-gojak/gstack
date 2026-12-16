<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class QrStickerTest extends TestCase
{
    private const KOMPUTER_AKTIF = '11111111-1111-1111-1111-111111111111';

    private const KOMPUTER_ARSIP = '22222222-2222-2222-2222-222222222222';

    private const KOMPUTER_TANPA_NAMA = '33333333-3333-3333-3333-333333333333';

    private const PRINTER_AKTIF = '44444444-4444-4444-4444-444444444444';

    protected function setUp(): void
    {
        parent::setUp();
        config(['glaravel.neon_auth_url' => 'https://auth.test']);
        Http::preventStrayRequests();

        Schema::dropIfExists('computers');
        Schema::create('computers', function (Blueprint $table) {
            foreach (['id', 'komputer', 'serial', 'status'] as $kolom) {
                $table->string($kolom)->nullable();
            }
        });
        DB::table('computers')->insert([
            ['id' => self::KOMPUTER_AKTIF, 'komputer' => 'PC-SATU', 'serial' => 'SNK1', 'status' => 'Aktif'],
            ['id' => self::KOMPUTER_ARSIP, 'komputer' => 'PC-LAMA', 'serial' => 'SNK9', 'status' => 'Arsip'],
            ['id' => self::KOMPUTER_TANPA_NAMA, 'komputer' => '', 'serial' => 'SNK2', 'status' => 'Aktif'],
        ]);

        Schema::dropIfExists('printers');
        Schema::create('printers', function (Blueprint $table) {
            foreach (['id', 'unit', 'serial', 'status'] as $kolom) {
                $table->string($kolom)->nullable();
            }
        });
        DB::table('printers')->insert([
            'id' => self::PRINTER_AKTIF, 'unit' => 'PERPUS', 'serial' => 'SNP1', 'status' => 'Aktif',
        ]);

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

    public function test_pengunjung_tidak_bisa_cetak_qr(): void
    {
        $this->post('/qr/cetak', ['jenis' => 'komputer', 'id' => [self::KOMPUTER_AKTIF]])
            ->assertRedirect('/login');
    }

    public function test_admin_mengunduh_pdf_qr_komputer(): void
    {
        $this->sebagaiAdmin();

        $respons = $this->post('/qr/cetak', ['jenis' => 'komputer', 'id' => [self::KOMPUTER_AKTIF]]);

        $respons->assertOk();
        $this->assertSame('application/pdf', $respons->headers->get('content-type'));
        $this->assertStringContainsString('attachment', (string) $respons->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF', $respons->getContent());
    }

    public function test_admin_mengunduh_pdf_qr_printer(): void
    {
        $this->sebagaiAdmin();

        $this->post('/qr/cetak', ['jenis' => 'printer', 'id' => [self::PRINTER_AKTIF]])
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_tidak_boleh_kosong(): void
    {
        $this->sebagaiAdmin();

        $this->post('/qr/cetak', ['jenis' => 'komputer', 'id' => []])
            ->assertSessionHasErrors('id');
    }

    public function test_jenis_tidak_valid_ditolak(): void
    {
        $this->sebagaiAdmin();

        $this->post('/qr/cetak', ['jenis' => 'lainnya', 'id' => [self::KOMPUTER_AKTIF]])
            ->assertSessionHasErrors('jenis');
    }

    public function test_komputer_tanpa_nama_tidak_ikut_dicetak(): void
    {
        $this->sebagaiAdmin();

        // Hanya satu dari dua id yang valid (satu komputer tanpa nama); tetap berhasil untuk yang valid.
        $this->post('/qr/cetak', ['jenis' => 'komputer', 'id' => [self::KOMPUTER_AKTIF, self::KOMPUTER_TANPA_NAMA]])
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_id_yang_sudah_tidak_ada_mengembalikan_404(): void
    {
        $this->sebagaiAdmin();

        $this->post('/qr/cetak', ['jenis' => 'komputer', 'id' => [self::KOMPUTER_TANPA_NAMA]])
            ->assertNotFound();
    }

    public function test_id_bukan_uuid_ditolak(): void
    {
        $this->sebagaiAdmin();

        $this->post('/qr/cetak', ['jenis' => 'komputer', 'id' => ['bukan-uuid']])
            ->assertSessionHasErrors('id.0');
    }
}

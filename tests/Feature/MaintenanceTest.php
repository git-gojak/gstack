<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MaintenanceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['glaravel.neon_auth_url' => 'https://auth.test']);
        Http::preventStrayRequests();

        // Tiruan tabel dan view database lama.
        DB::statement('drop view if exists maintenance_public_data');
        Schema::dropIfExists('maintenance');
        Schema::create('maintenance', function (Blueprint $table) {
            $table->date('tanggal');
            $table->string('jenis_aset');
            foreach (['nama_aset', 'serial', 'nama_aset_public', 'serial_public', 'kegiatan', 'keterangan', 'kondisi', 'teknisi', 'jadwal'] as $kolom) {
                $table->string($kolom)->nullable();
            }
            $table->timestamp('created_at')->nullable();
        });
        DB::statement('create view maintenance_public_data as select tanggal, jenis_aset, nama_aset_public as nama_aset, serial_public as serial, kegiatan, keterangan, kondisi, teknisi, jadwal, created_at from maintenance');

        for ($i = 1; $i <= 12; $i++) {
            $this->catatan(sprintf('2026-01-%02d', $i), "PC-ASLI-$i", "SN-RAHASIA-$i", "PC**$i", "********$i", "Catatan nomor $i");
        }

        Schema::dropIfExists('users');
        Schema::create('users', function (Blueprint $table) {
            $table->string('auth_user_id');
            $table->string('nama');
            $table->string('email');
            $table->string('role');
            $table->boolean('is_active');
        });
        DB::table('users')->insert([
            'auth_user_id' => 'a1', 'nama' => 'Admin Uji', 'email' => 'admin@contoh.test', 'role' => 'Admin', 'is_active' => true,
        ]);
    }

    private function catatan(string $tanggal, string $nama, string $serial, string $samaran, string $serialSamaran, string $keterangan): void
    {
        DB::table('maintenance')->insert([
            'tanggal' => $tanggal, 'jenis_aset' => 'Komputer', 'nama_aset' => $nama, 'serial' => $serial,
            'nama_aset_public' => $samaran, 'serial_public' => $serialSamaran, 'kegiatan' => 'Perawatan',
            'keterangan' => $keterangan, 'kondisi' => 'Baik', 'teknisi' => 'Teknisi',
        ]);
    }

    private function sebagaiAdmin(bool $sesiBerlaku = true): void
    {
        Http::fake(['https://auth.test/get-session' => Http::response($sesiBerlaku ? ['user' => ['id' => 'a1']] : 'null')]);
        $this->withSession(['admin' => ['id' => 'a1', 'nama' => 'Admin Uji', 'email' => 'admin@contoh.test', 'neon' => 'session_token=abc']]);
    }

    public function test_pengunjung_melihat_data_tersamar_terbaru_dulu(): void
    {
        $this->get('/maintenance')
            ->assertOk()
            ->assertSee('Total 12')
            ->assertSee('Menampilkan 1–10 dari 12')
            // Pilihan jumlah baris ada di bawah tabel, tetap terhubung ke form pencarian.
            ->assertSeeInOrder(['</table>', 'form="cari-maintenance"'], false)
            ->assertSeeInOrder(['Catatan nomor 12', 'Catatan nomor 3'])
            ->assertSee('PC**12')
            ->assertDontSee('PC-ASLI')
            ->assertDontSee('SN-RAHASIA');
    }

    public function test_pencarian_pengunjung_tidak_mencocokkan_nilai_asli(): void
    {
        $this->get('/maintenance?q=rahasia')->assertSee('Tidak ada riwayat yang cocok');
        $this->get('/maintenance?q=NOMOR 7')->assertSee('Catatan nomor 7')->assertDontSee('Catatan nomor 8');
        // Tanda % dicari sebagai huruf biasa.
        $this->get('/maintenance?q=%25')->assertSee('Tidak ada riwayat yang cocok');
    }

    public function test_admin_melihat_data_lengkap_dan_bisa_mencari_serial(): void
    {
        $this->sebagaiAdmin();

        $this->get('/maintenance?q=rahasia-5')
            ->assertSee('PC-ASLI-5')
            ->assertSee('SN-RAHASIA-5')
            ->assertDontSee('disamarkan');
    }

    public function test_sesi_admin_tidak_berlaku_kembali_tersamar(): void
    {
        $this->sebagaiAdmin(sesiBerlaku: false);

        $this->get('/maintenance')->assertOk()->assertDontSee('SN-RAHASIA')->assertSessionMissing('admin');
    }

    public function test_urut_paginasi_dan_parameter_aneh(): void
    {
        $this->get('/maintenance?urut=tanggal&arah=naik')->assertSeeInOrder(['Catatan nomor 1<', 'Catatan nomor 2<'], false);
        $this->get('/maintenance?hal=2')->assertSee('Menampilkan 11–12 dari 12');
        $this->get('/maintenance?hal=99&per=semua')->assertSee('Menampilkan 1–12 dari 12');
        $this->get('/maintenance?urut=drop&per=999&q[]=x')->assertOk()->assertSee('Menampilkan 1–10 dari 12');
    }

    public function test_database_gagal_menampilkan_pesan(): void
    {
        DB::statement('drop view maintenance_public_data');

        $this->get('/maintenance')->assertOk()->assertSee('Data gagal dimuat');
    }
}

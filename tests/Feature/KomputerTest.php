<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class KomputerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['glaravel.neon_auth_url' => 'https://auth.test']);
        Http::preventStrayRequests();

        // Tiruan tabel dan view database lama.
        DB::statement('drop view if exists computers_public_data');
        Schema::dropIfExists('computers');
        Schema::create('computers', function (Blueprint $table) {
            $table->string('id')->nullable();
            $table->integer('tahun')->nullable();
            foreach (['komputer', 'komputer_public', 'merek', 'model', 'serial', 'serial_public', 'cpu', 'core', 'thread', 'ram', 'storage', 'gpu', 'os', 'pengguna', 'pengguna_public', 'scan_terakhir', 'perubahan', 'status'] as $kolom) {
                $table->string($kolom)->nullable();
            }
        });
        DB::statement("create view computers_public_data as select id, tahun, komputer_public as komputer, merek, model, serial_public as serial, cpu, core, thread, ram, storage, gpu, os, pengguna_public as pengguna, scan_terakhir, perubahan, status from computers where lower(status) <> 'arsip'");

        for ($i = 1; $i <= 12; $i++) {
            DB::table('computers')->insert([
                'id' => sprintf('00000000-0000-0000-0000-%012d', $i), 'tahun' => 2020 + $i % 5, 'komputer' => "PC-ASLI-$i", 'komputer_public' => "PC****$i", 'merek' => 'Dell', 'model' => "Model $i",
                'serial' => "SN-RAHASIA-$i", 'serial_public' => "********$i", 'cpu' => "CPU $i", 'pengguna' => "BAA-Budi$i", 'pengguna_public' => 'BAA-*****', 'status' => 'Aktif',
            ]);
        }
        DB::table('computers')->insert(['id' => '00000000-0000-0000-0000-000000000099', 'komputer' => 'PC-ARSIP', 'komputer_public' => 'PC****', 'merek' => 'HP', 'model' => 'Lama', 'serial' => 'SN-ARSIP', 'serial_public' => '****', 'pengguna' => 'X-Y', 'pengguna_public' => 'X-*', 'status' => 'Arsip']);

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

    public function test_pengunjung_melihat_data_tersamar_tanpa_arsip(): void
    {
        $this->get('/komputer')
            ->assertOk()
            ->assertSee('Total 12 komputer aktif')
            ->assertSee('Menampilkan 1–10 dari 12')
            ->assertSee('PC****1')
            ->assertSee('BAA-*****')
            ->assertDontSee('PC-ASLI')
            ->assertDontSee('SN-RAHASIA')
            ->assertDontSee('Budi')
            ->assertDontSee('PC-ARSIP')
            ->assertDontSee('Tampilkan arsip')
            ->assertSeeInOrder(['</table>', 'form="cari-komputer"'], false);
    }

    public function test_pencarian_pengunjung_tidak_mencocokkan_nilai_asli(): void
    {
        $this->get('/komputer?q=rahasia')->assertSee('Tidak ada komputer yang cocok');
        $this->get('/komputer?q=budi')->assertSee('Tidak ada komputer yang cocok');
        $this->get('/komputer?q=model 7')->assertSee('Model 7')->assertDontSee('Model 8');
        $this->get('/komputer?q=%25')->assertSee('Tidak ada komputer yang cocok');
    }

    public function test_admin_melihat_data_lengkap_dan_bisa_menampilkan_arsip(): void
    {
        $this->sebagaiAdmin();

        $this->get('/komputer?q=rahasia-5')->assertSee('PC-ASLI-5')->assertSee('SN-RAHASIA-5')->assertSee('Budi5')->assertDontSee('disamarkan');
        $this->get('/komputer')->assertSee('Tampilkan arsip')->assertSee('(1 diarsipkan)')->assertDontSee('PC-ARSIP');
        $this->get('/komputer?arsip=1')->assertSee('PC-ARSIP')->assertSee('Sembunyikan arsip');
    }

    public function test_pengunjung_tidak_bisa_memaksa_arsip(): void
    {
        $this->get('/komputer?arsip=1')->assertOk()->assertDontSee('PC-ARSIP')->assertDontSee('PC****</');
    }

    public function test_urut_paginasi_dan_parameter_aneh(): void
    {
        $this->get('/komputer?urut=tahun&arah=turun')->assertOk();
        $this->get('/komputer?urut=model&arah=naik')->assertSeeInOrder(['Model 1<', 'Model 10<'], false);
        $this->get('/komputer?hal=2')->assertSee('Menampilkan 11–12 dari 12');
        $this->get('/komputer?hal=99&per=semua')->assertSee('Menampilkan 1–12 dari 12');
        $this->get('/komputer?urut=drop&per=999&q[]=x')->assertOk()->assertSee('Menampilkan 1–10 dari 12');
    }

    public function test_database_gagal_menampilkan_pesan(): void
    {
        DB::statement('drop view computers_public_data');

        $this->get('/komputer')->assertOk()->assertSee('Data gagal dimuat');
    }
}

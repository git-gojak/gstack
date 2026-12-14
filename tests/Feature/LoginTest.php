<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LoginTest extends TestCase
{
    private const AUTH = 'https://auth.test/neondb/auth';

    protected function setUp(): void
    {
        parent::setUp();
        config(['glaravel.neon_auth_url' => self::AUTH]);
        Http::preventStrayRequests();

        // Tiruan tabel public.users milik database lama.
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

    private function palsukanNeon(array $balasan = []): void
    {
        Http::fake($balasan + [
            self::AUTH.'/sign-in/email' => Http::response(['user' => ['id' => 'a1']], 200, [
                'Set-Cookie' => '__Secure-neon-auth.session_token=abc; Path=/; HttpOnly; Secure',
            ]),
            self::AUTH.'/get-session' => Http::response(['user' => ['id' => 'a1']]),
            '*' => Http::response(['status' => true]),
        ]);
    }

    private function sesiAdmin(): array
    {
        return ['admin' => ['id' => 'a1', 'nama' => 'Admin Uji', 'email' => 'admin@contoh.test', 'neon' => 'session_token=abc']];
    }

    private function masuk(array $tambahan = [])
    {
        return $this->post('/login', $tambahan + ['email' => 'admin@contoh.test', 'password' => 'rahasia123']);
    }

    public function test_halaman_login_tampil_dan_dasbor_punya_tombol_masuk(): void
    {
        $this->get('/login')->assertOk()->assertSee('Masuk Admin')->assertSee('Ingat saya');
        $this->get('/')->assertOk()->assertSee(route('login'));
    }

    public function test_admin_aktif_bisa_masuk(): void
    {
        $this->palsukanNeon();

        $this->masuk()->assertRedirect('/')->assertSessionHas('admin.neon', '__Secure-neon-auth.session_token=abc');
        $this->assertAuthenticated();
        $this->get('/')->assertSee('Ganti password')->assertSee('Keluar');
        Http::assertSent(fn ($r) => $r->url() === self::AUTH.'/sign-in/email' && str_starts_with($r->header('Origin')[0] ?? '', 'http://localhost'));
    }

    public function test_ingat_saya_memasang_cookie(): void
    {
        $this->palsukanNeon();

        $this->masuk(['ingat' => '1'])->assertCookie('gl_ingat');
    }

    public function test_password_salah_ditolak(): void
    {
        $this->palsukanNeon([self::AUTH.'/sign-in/email' => Http::response([], 401)]);

        $this->masuk()->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_akun_nonaktif_ditolak(): void
    {
        $this->palsukanNeon();
        DB::table('users')->update(['is_active' => false]);

        $this->masuk()->assertSessionHasErrors('email');
        $this->assertGuest();
        Http::assertSent(fn ($r) => $r->url() === self::AUTH.'/sign-out');
    }

    public function test_percobaan_login_dibatasi(): void
    {
        $this->palsukanNeon([self::AUTH.'/sign-in/email' => Http::response([], 401)]);

        for ($i = 0; $i < 6; $i++) {
            $this->masuk();
        }

        Http::assertSentCount(5);
    }

    public function test_pengunjung_tidak_bisa_ganti_password(): void
    {
        $this->get('/akun/password')->assertRedirect('/login');
        $this->post('/akun/password')->assertRedirect('/login');
    }

    public function test_admin_ganti_password_minimal_8(): void
    {
        $this->palsukanNeon();
        $this->withSession($this->sesiAdmin());

        $this->post('/akun/password', ['current_password' => 'lama1234', 'password' => 'pendek', 'password_confirmation' => 'pendek'])
            ->assertSessionHasErrors('password');
        $this->post('/akun/password', ['current_password' => 'lama1234', 'password' => 'baru12345', 'password_confirmation' => 'baru12345'])
            ->assertSessionHas('pesan', 'Password berhasil diganti.');
    }

    public function test_sesi_neon_habis_dikeluarkan(): void
    {
        $this->palsukanNeon([self::AUTH.'/get-session' => Http::response('null')]);
        $this->withSession($this->sesiAdmin());

        $this->get('/akun/password')->assertRedirect('/login');
    }

    public function test_minta_reset_hanya_mengirim_untuk_admin(): void
    {
        $this->palsukanNeon();

        $this->post('/lupa-password', ['email' => 'orang@lain.test'])->assertSessionHas('pesan');
        Http::assertNothingSent();

        $this->post('/lupa-password', ['email' => 'Admin@contoh.test'])->assertSessionHas('pesan');
        Http::assertSent(fn ($r) => $r->url() === self::AUTH.'/request-password-reset'
            && $r['redirectTo'] === route('password.reset'));
    }

    public function test_reset_password_dengan_token(): void
    {
        $this->palsukanNeon();

        $this->get('/reset-password?token=t0k3n')->assertOk()->assertSee('t0k3n');
        $this->get('/reset-password?error=INVALID_TOKEN')->assertSee('Minta tautan baru');
        $this->post('/reset-password', ['token' => 't0k3n', 'password' => 'baru12345', 'password_confirmation' => 'baru12345'])
            ->assertRedirect('/login');
    }

    public function test_keluar(): void
    {
        $this->palsukanNeon();
        $this->withSession($this->sesiAdmin());

        $this->post('/logout')->assertRedirect('/')->assertSessionMissing('admin');
        Http::assertSent(fn ($r) => $r->url() === self::AUTH.'/sign-out');
    }
}

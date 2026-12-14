<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Middleware\AturUmurSesi;
use App\Services\AdminService;
use App\Services\NeonAuth;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request, NeonAuth $neon, AdminService $admin): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:254'],
            'password' => ['required', 'string', 'max:128'],
        ]);
        $ingat = $request->boolean('ingat');
        $origin = $request->getSchemeAndHttpHost();

        $hasil = $neon->masuk(mb_strtolower($data['email']), $data['password'], $ingat, $origin);

        if (is_int($hasil)) {
            throw ValidationException::withMessages(['email' => match (true) {
                in_array($hasil, [400, 401], true) => 'Email atau password salah.',
                $hasil === 429 => 'Terlalu banyak percobaan. Coba lagi sebentar.',
                default => 'Layanan login sedang bermasalah. Coba lagi nanti.',
            }]);
        }

        $profil = $admin->aktif($hasil['id']);

        if (! $profil) {
            $neon->keluar($hasil['cookie'], $origin);

            throw ValidationException::withMessages(['email' => 'Akun ini tidak memiliki akses Admin aktif.']);
        }

        // Saat cookie "ingat" dipasang atau dihapus, umur sesi ikut disesuaikan.
        config([
            'session.lifetime' => $ingat ? AturUmurSesi::MENIT : 120,
            'session.expire_on_close' => ! $ingat,
        ]);
        Cookie::queue($ingat
            ? Cookie::make(AturUmurSesi::COOKIE, '1', AturUmurSesi::MENIT)
            : Cookie::forget(AturUmurSesi::COOKIE));

        $request->session()->regenerate();
        $request->session()->put('admin', [...$profil, 'neon' => $hasil['cookie']]);

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request, NeonAuth $neon): RedirectResponse
    {
        if ($sesi = $request->session()->get('admin')) {
            $neon->keluar($sesi['neon'], $request->getSchemeAndHttpHost());
        }

        Cookie::queue(Cookie::forget(AturUmurSesi::COOKIE));
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('dashboard');
    }
}

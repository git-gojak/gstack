<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AdminService;
use App\Services\NeonAuth;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PasswordController extends Controller
{
    public function lupa(): View
    {
        return view('auth.lupa-password');
    }

    public function kirimTautan(Request $request, NeonAuth $neon, AdminService $admin): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:254']]);
        $email = mb_strtolower($data['email']);

        if ($admin->emailAktif($email)) {
            $status = $neon->mintaReset($email, route('password.reset'), $request->getSchemeAndHttpHost());

            if ($status >= 300) {
                throw ValidationException::withMessages([
                    'email' => 'Tautan belum bisa dikirim. Coba lagi beberapa menit lagi.',
                ]);
            }
        }

        // Pesan sama untuk email apa pun, agar tidak membocorkan akun mana yang ada.
        return back()->with('pesan', 'Jika email itu milik Admin, tautan atur password sudah dikirim. Cek kotak masuk dan folder spam. Tautan berlaku 1 jam.');
    }

    public function formReset(Request $request): View
    {
        return view('auth.reset-password', [
            'token' => (string) $request->query('token', ''),
        ]);
    }

    public function reset(Request $request, NeonAuth $neon): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:200'],
            'password' => ['required', 'string', 'min:8', 'max:128', 'confirmed'],
        ]);

        $status = $neon->reset($data['token'], $data['password'], $request->getSchemeAndHttpHost());

        if ($status >= 300) {
            throw ValidationException::withMessages([
                'password' => $status === 400
                    ? 'Tautan tidak berlaku lagi. Minta tautan baru.'
                    : 'Password belum bisa disimpan. Coba lagi nanti.',
            ]);
        }

        return redirect()->route('login')->with('pesan', 'Password baru tersimpan. Silakan masuk.');
    }

    public function ubah(): View
    {
        return view('auth.ganti-password');
    }

    public function simpan(Request $request, NeonAuth $neon): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string', 'max:128'],
            'password' => ['required', 'string', 'min:8', 'max:128', 'confirmed'],
        ]);

        $status = $neon->gantiPassword(
            $request->session()->get('admin')['neon'],
            $data['current_password'],
            $data['password'],
            $request->getSchemeAndHttpHost(),
        );

        if ($status >= 300) {
            throw ValidationException::withMessages([
                'current_password' => $status === 400
                    ? 'Password lama salah.'
                    : 'Password belum bisa diganti. Coba lagi nanti.',
            ]);
        }

        return back()->with('pesan', 'Password berhasil diganti.');
    }
}

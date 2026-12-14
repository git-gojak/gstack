<?php

namespace App\Providers;

use Illuminate\Auth\GenericUser;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Akun ada di Neon Auth; "user" Laravel diambil dari sesi.
        Auth::viaRequest('sesi-neon', function (Request $request) {
            $admin = $request->hasSession() ? $request->session()->get('admin') : null;

            return $admin ? new GenericUser(['id' => $admin['id'], 'nama' => $admin['nama'], 'email' => $admin['email']]) : null;
        });

        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by('login|'.mb_strtolower((string) $request->input('email')).'|'.$request->ip())
                ->response(fn () => back()->withErrors(['email' => 'Terlalu banyak percobaan. Coba lagi 1 menit lagi.'])->onlyInput('email')),
            Limit::perMinute(20)->by('login-ip|'.$request->ip()),
        ]);

        RateLimiter::for('reset', fn (Request $request) => Limit::perMinute(5)->by('reset|'.$request->ip()));
    }
}

<?php

namespace App\Http\Middleware;

use App\Services\AdminService;
use App\Services\NeonAuth;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memastikan sesi Neon masih berlaku dan akun masih Admin aktif.
 *
 * Tanpa parameter: halaman khusus Admin.
 * Parameter "opsional": halaman publik yang menampilkan data lengkap untuk Admin;
 * sesi yang tidak berlaku lagi diturunkan menjadi pengunjung.
 */
class PastikanAdminAktif
{
    public function __construct(private NeonAuth $neon, private AdminService $admin) {}

    public function handle(Request $request, Closure $next, ?string $mode = null): Response
    {
        $sesi = $request->session()->get('admin');

        if (! $sesi && $mode === 'opsional') {
            return $next($request);
        }

        if (! $sesi
            || ! $this->neon->sesiBerlaku($sesi['neon'], $request->getSchemeAndHttpHost())
            || ! $this->admin->aktif($sesi['id'])) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            Auth::forgetGuards();

            return $mode === 'opsional'
                ? $next($request)
                : redirect()->route('login')->with('pesan', 'Sesi berakhir. Silakan masuk lagi.');
        }

        return $next($request);
    }
}

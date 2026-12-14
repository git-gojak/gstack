<?php

namespace App\Http\Middleware;

use App\Services\AdminService;
use App\Services\NeonAuth;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Untuk halaman khusus Admin: sesi Neon masih berlaku dan akun masih Admin aktif.
 */
class PastikanAdminAktif
{
    public function __construct(private NeonAuth $neon, private AdminService $admin) {}

    public function handle(Request $request, Closure $next): Response
    {
        $sesi = $request->session()->get('admin');

        if (! $sesi
            || ! $this->neon->sesiBerlaku($sesi['neon'], $request->getSchemeAndHttpHost())
            || ! $this->admin->aktif($sesi['id'])) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('pesan', 'Sesi berakhir. Silakan masuk lagi.');
        }

        return $next($request);
    }
}

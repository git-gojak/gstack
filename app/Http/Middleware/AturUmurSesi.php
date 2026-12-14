<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * "Ingat saya": sesi 7 hari (sama dengan umur sesi Neon Auth).
 * Tanpa itu, sesi habis saat browser ditutup. Harus berjalan sebelum StartSession.
 */
class AturUmurSesi
{
    public const COOKIE = 'gl_ingat';

    public const MENIT = 60 * 24 * 7;

    public function handle(Request $request, Closure $next): Response
    {
        $ingat = $request->cookies->has(self::COOKIE);

        config([
            'session.lifetime' => $ingat ? self::MENIT : 120,
            'session.expire_on_close' => ! $ingat,
        ]);

        return $next($request);
    }
}

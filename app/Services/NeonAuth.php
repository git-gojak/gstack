<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Penghubung ke Neon Auth (Better Auth). Password tidak pernah disimpan di GLaravel.
 */
class NeonAuth
{
    /** @return array{id: string, cookie: string}|int Data sesi, atau kode HTTP bila gagal. */
    public function masuk(string $email, string $password, bool $ingat, string $origin): array|int
    {
        $balasan = $this->kirim($origin, 'post', 'sign-in/email', [
            'email' => $email,
            'password' => $password,
            'rememberMe' => $ingat,
        ]);

        if (! $balasan?->successful()) {
            return $balasan?->status() ?? 503;
        }

        $id = $balasan->json('user.id');
        $cookie = $this->cookieSesi($balasan);

        return $id && $cookie ? ['id' => $id, 'cookie' => $cookie] : 503;
    }

    public function sesiBerlaku(string $cookie, string $origin): bool
    {
        $balasan = $this->kirim($origin, 'get', 'get-session', [], $cookie);

        return (bool) $balasan?->successful() && filled($balasan->json('user.id'));
    }

    public function keluar(string $cookie, string $origin): void
    {
        $this->kirim($origin, 'post', 'sign-out', [], $cookie);
    }

    public function gantiPassword(string $cookie, string $lama, string $baru, string $origin): int
    {
        return $this->kirim($origin, 'post', 'change-password', [
            'currentPassword' => $lama,
            'newPassword' => $baru,
            'revokeOtherSessions' => false,
        ], $cookie)?->status() ?? 503;
    }

    public function mintaReset(string $email, string $tujuan, string $origin): int
    {
        return $this->kirim($origin, 'post', 'request-password-reset', [
            'email' => $email,
            'redirectTo' => $tujuan,
        ])?->status() ?? 503;
    }

    public function reset(string $token, string $baru, string $origin): int
    {
        return $this->kirim($origin, 'post', 'reset-password', [
            'token' => $token,
            'newPassword' => $baru,
        ])?->status() ?? 503;
    }

    private function kirim(string $origin, string $metode, string $jalur, array $data = [], ?string $cookie = null): ?Response
    {
        $dasar = rtrim((string) config('glaravel.neon_auth_url'), '/');

        if ($dasar === '') {
            report(new \RuntimeException('NEON_AUTH_BASE_URL belum diisi.'));

            return null;
        }

        $permintaan = Http::timeout(10)->acceptJson()->withHeaders(array_filter([
            'Origin' => $origin,
            'Cookie' => $cookie,
        ]));

        try {
            $balasan = $metode === 'get'
                ? $permintaan->get("$dasar/$jalur")
                : $this->post($permintaan, "$dasar/$jalur", $data);
        } catch (ConnectionException $e) {
            report($e);

            return null;
        }

        if ($balasan->status() === 403 || $balasan->serverError()) {
            // Hanya kode galat yang dicatat; isi permintaan (password) tidak.
            logger()->warning('Neon Auth menolak permintaan', [
                'jalur' => $jalur,
                'status' => $balasan->status(),
                'kode' => $balasan->json('code'),
            ]);
        }

        return $balasan;
    }

    private function post(PendingRequest $permintaan, string $url, array $data): Response
    {
        // Better Auth menolak body "[]", jadi body kosong dikirim sebagai "{}".
        return $data === []
            ? $permintaan->withBody('{}', 'application/json')->post($url)
            : $permintaan->post($url, $data);
    }

    private function cookieSesi(Response $balasan): string
    {
        return collect($balasan->toPsrResponse()->getHeader('Set-Cookie'))
            ->map(fn (string $baris) => trim(explode(';', $baris)[0]))
            ->filter(fn (string $pasangan) => str_contains($pasangan, 'session_token='))
            ->implode('; ');
    }
}

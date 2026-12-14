<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Profil Admin di tabel public.users. Hanya dibaca.
 */
class AdminService
{
    /** @return array{id: string, nama: string, email: string}|null */
    public function aktif(string $authId): ?array
    {
        $admin = $this->kueri()->where('auth_user_id', $authId)->first();

        return $admin ? ['id' => $authId, 'nama' => (string) $admin->nama, 'email' => (string) $admin->email] : null;
    }

    public function emailAktif(string $email): bool
    {
        return $this->kueri()->whereRaw('lower(email) = ?', [mb_strtolower($email)])->exists();
    }

    private function kueri()
    {
        return DB::table('users')->where('role', 'Admin')->where('is_active', true);
    }
}

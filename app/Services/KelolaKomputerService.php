<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Tambah, ubah, arsip, dan aktifkan lagi komputer. Komputer tidak pernah dihapus.
 * Trigger database mencatat pelaku dan data sebelum/sesudah di log aktivitas.
 */
class KelolaKomputerService
{
    /** Isian formulir (kecuali serial, yang tidak bisa diubah setelah dibuat). */
    public const ISIAN = ['komputer', 'merek', 'model', 'tahun', 'pengguna', 'cpu', 'core', 'thread', 'ram', 'storage', 'gpu', 'os'];

    public function cari(string $id): ?object
    {
        return DB::table('computers')->where('id', $id)->first();
    }

    /** @param array<string, mixed> $data sudah divalidasi */
    public function tambah(string $authId, array $data): string
    {
        return $this->sebagaiAdmin($authId, function (string $admin) use ($data) {
            $id = (string) Str::uuid();
            DB::table('computers')->insert([
                'id' => $id,
                'serial' => $data['serial'],
                ...array_intersect_key($data, array_flip(self::ISIAN)),
                'status' => 'Aktif',
                'created_by' => $admin,
                'updated_by' => $admin,
            ]);

            return $id;
        });
    }

    /** @param array<string, mixed> $data sudah divalidasi; serial diabaikan */
    public function ubah(string $authId, string $id, array $data): bool
    {
        return $this->sebagaiAdmin($authId, fn (string $admin) => DB::table('computers')
            ->where('id', $id)
            ->whereRaw("lower(coalesce(status, '')) <> 'arsip'")
            ->update([...array_intersect_key($data, array_flip(self::ISIAN)), 'updated_by' => $admin]) === 1);
    }

    public function arsipkan(string $authId, string $id, bool $arsip): bool
    {
        return $this->sebagaiAdmin($authId, fn (string $admin) => DB::table('computers')
            ->where('id', $id)
            ->whereRaw("lower(coalesce(status, '')) ".($arsip ? '<>' : '=')." 'arsip'")
            ->update($arsip
                ? ['status' => 'Arsip', 'archived_at' => now(), 'archived_by' => $admin, 'updated_by' => $admin]
                : ['status' => 'Aktif', 'archived_at' => null, 'archived_by' => null, 'updated_by' => $admin]) === 1);
    }

    private function sebagaiAdmin(string $authId, callable $kerja): mixed
    {
        return DB::transaction(function () use ($authId, $kerja) {
            // Dipakai trigger database untuk mencatat siapa pelakunya di log aktivitas.
            if (DB::connection()->getDriverName() === 'pgsql') {
                DB::select("select set_config('app.auth_user_id', ?, true)", [$authId]);
            }

            $admin = DB::table('users')->where('auth_user_id', $authId)->where('role', 'Admin')->where('is_active', true)->value('id');
            abort_if($admin === null, 403);

            return $kerja((string) $admin);
        });
    }
}

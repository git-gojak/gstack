<?php

namespace App\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Riwayat maintenance. Hanya membaca database (riwayat tidak pernah diubah atau dihapus).
 * Pengunjung membaca view yang sudah disamarkan, sehingga pencarian juga tidak bisa
 * mencocokkan nama atau serial asli.
 */
class MaintenanceService
{
    /** Kolom yang boleh diurutkan: parameter URL => judul kolom. */
    public const KOLOM = [
        'tanggal' => 'Tanggal',
        'jenis_aset' => 'Jenis',
        'nama_aset' => 'Nama Perangkat',
        'serial' => 'Serial',
        'kegiatan' => 'Kegiatan',
        'keterangan' => 'Keterangan',
        'kondisi' => 'Kondisi',
        'teknisi' => 'Penanganan',
    ];

    public const PER_HALAMAN = ['10', '20', '50', 'semua'];

    /** @return array{baris: LengthAwarePaginator, total: int, perawatan: int, perbaikan: int} */
    public function daftar(bool $admin, string $cari, ?string $urut, string $arah, string $per, int $halaman): array
    {
        return DB::transaction(function () use ($admin, $cari, $urut, $arah, $per, $halaman) {
            if (DB::connection()->getDriverName() === 'pgsql') {
                DB::statement('SET TRANSACTION READ ONLY');
            }

            $sumber = fn () => DB::table($admin ? 'maintenance' : 'maintenance_public_data');
            $kueri = $sumber()->select(['tanggal', 'jenis_aset', 'nama_aset', 'serial', 'kegiatan', 'keterangan', 'kondisi', 'teknisi']);

            if ($cari !== '') {
                // Tanda % dan _ dari pengguna dicari sebagai huruf biasa.
                $pola = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($cari)).'%';
                $kueri->where(function ($q) use ($pola) {
                    foreach ([...array_keys(self::KOLOM), 'jadwal'] as $kolom) {
                        $q->orWhereRaw("lower(cast($kolom as text)) like ? escape '!'", [$pola]);
                    }
                });
            }

            // Nama kolom hanya diambil dari daftar di atas, bukan langsung dari pengguna.
            if ($urut !== null && isset(self::KOLOM[$urut])) {
                $arah = $arah === 'turun' ? 'desc' : 'asc';
                $nilai = $urut === 'tanggal' ? $urut : "lower($urut)";
                $kueri->orderByRaw("case when $urut is null then 1 else 0 end")->orderByRaw("$nilai $arah");
            }
            $kueri->orderByDesc('tanggal')->orderByDesc('created_at');

            $hasil = (clone $kueri)->count();
            $jumlah = $per === 'semua' ? max($hasil, 1) : (int) $per;
            $halaman = min(max($halaman, 1), max((int) ceil($hasil / $jumlah), 1));

            return [
                'baris' => $kueri->paginate($jumlah, ['*'], 'hal', $halaman, $hasil),
                'total' => $sumber()->count(),
                'perawatan' => $sumber()->where('kegiatan', 'Perawatan')->count(),
                'perbaikan' => $sumber()->where('kegiatan', 'Perbaikan')->count(),
            ];
        });
    }
}

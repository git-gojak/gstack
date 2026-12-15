<?php

namespace App\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Daftar komputer. Hanya membaca database.
 * Pengunjung membaca view yang sudah disamarkan, sehingga pencarian juga tidak bisa
 * mencocokkan nama, serial, atau pengguna asli.
 */
class KomputerService
{
    /** Kolom yang boleh diurutkan: parameter URL => judul kolom. */
    public const KOLOM = [
        'komputer' => 'Computer Name',
        'merek' => 'Manufacturer',
        'model' => 'Model',
        'serial' => 'Serial',
        'pengguna' => 'Pengguna',
        'tahun' => 'Tahun',
    ];

    public const PER_HALAMAN = ['10', '20', '50', 'semua'];

    /** @return array{baris: LengthAwarePaginator, total: int, arsip: int} */
    public function daftar(bool $admin, bool $denganArsip, string $cari, ?string $urut, string $arah, string $per, int $halaman): array
    {
        return DB::transaction(function () use ($admin, $denganArsip, $cari, $urut, $arah, $per, $halaman) {
            if (DB::connection()->getDriverName() === 'pgsql') {
                DB::statement('SET TRANSACTION READ ONLY');
            }

            $tampil = $admin && $denganArsip;
            $sumber = function (bool $semua = false) use ($admin) {
                $kueri = DB::table($admin ? 'computers' : 'computers_public_data');

                return $admin && ! $semua ? $kueri->whereRaw("lower(coalesce(status, '')) <> 'arsip'") : $kueri;
            };

            $kueri = $sumber($tampil)->select(['id', ...array_keys(self::KOLOM), 'cpu', 'core', 'thread', 'ram', 'storage', 'gpu', 'os', 'scan_terakhir', 'perubahan', 'status']);

            if ($cari !== '') {
                // Tanda % dan _ dari pengguna dicari sebagai huruf biasa.
                $pola = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($cari)).'%';
                $kueri->where(function ($q) use ($pola) {
                    foreach (array_keys(self::KOLOM) as $kolom) {
                        $q->orWhereRaw("lower(cast($kolom as text)) like ? escape '!'", [$pola]);
                    }
                });
            }

            // Nama kolom hanya diambil dari daftar di atas, bukan langsung dari pengguna.
            if ($urut !== null && isset(self::KOLOM[$urut])) {
                $arah = $arah === 'turun' ? 'desc' : 'asc';
                $nilai = $urut === 'tahun' ? $urut : "lower(cast($urut as text))";
                $kueri->orderByRaw("case when $urut is null then 1 else 0 end")->orderByRaw("$nilai $arah");
            }
            $kueri->orderByRaw('lower(cast(komputer as text))');

            $hasil = (clone $kueri)->count();
            $jumlah = $per === 'semua' ? max($hasil, 1) : (int) $per;
            $halaman = min(max($halaman, 1), max((int) ceil($hasil / $jumlah), 1));

            return [
                'baris' => $kueri->paginate($jumlah, ['*'], 'hal', $halaman, $hasil),
                'total' => $sumber()->count(),
                'arsip' => $admin ? $sumber(true)->whereRaw("lower(coalesce(status, '')) = 'arsip'")->count() : 0,
            ];
        });
    }
}

<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Daftar printer. Hanya membaca database.
 * Pengunjung membaca view yang serialnya sudah disamarkan, sehingga pencarian juga
 * tidak bisa mencocokkan serial asli.
 */
class PrinterService
{
    /** Kolom yang boleh diurutkan: parameter URL => judul kolom. "mp" diurutkan lewat tanggal FTP. */
    public const KOLOM = [
        'serial' => 'Serial',
        'unit' => 'Unit',
        'merek' => 'Merek',
        'model' => 'Model',
        'tinta' => 'Jenis Tinta',
        'ftp' => 'Tanggal FTP',
        'mp' => 'Masa Pakai',
    ];

    public const PER_HALAMAN = ['10', '20', '50', 'semua'];

    /** Selisih FTP sampai hari ini, mis. "5 tahun 10 bulan 3 hari". Kosong atau di masa depan: "-". */
    public static function masaPakai(?string $ftp, CarbonImmutable $hariIni): string
    {
        if (! $ftp) {
            return '-';
        }

        try {
            $awal = CarbonImmutable::parse($ftp, 'Asia/Jakarta')->startOfDay();
        } catch (\Throwable) {
            return '-';
        }

        $hariIni = $hariIni->startOfDay();
        if ($awal->greaterThan($hariIni)) {
            return '-';
        }

        $selisih = $awal->diff($hariIni);
        $bagian = [];
        foreach ([[$selisih->y, 'tahun'], [$selisih->m, 'bulan'], [$selisih->d, 'hari']] as [$jumlah, $satuan]) {
            if ($jumlah > 0) {
                $bagian[] = $jumlah.' '.$satuan;
            }
        }

        return $bagian ? implode(' ', $bagian) : '0 hari';
    }

    /** @return array{baris: LengthAwarePaginator, total: int, arsip: int} */
    public function daftar(bool $admin, bool $denganArsip, string $cari, ?string $urut, string $arah, string $per, int $halaman): array
    {
        return DB::transaction(function () use ($admin, $denganArsip, $cari, $urut, $arah, $per, $halaman) {
            if (DB::connection()->getDriverName() === 'pgsql') {
                DB::statement('SET TRANSACTION READ ONLY');
            }

            $sumber = function (bool $semua = false) use ($admin) {
                $kueri = DB::table($admin ? 'printers' : 'printers_public_data');

                return $admin && ! $semua ? $kueri->whereRaw("lower(coalesce(status, '')) <> 'arsip'") : $kueri;
            };

            $kueri = $sumber($admin && $denganArsip)->select(['id', 'serial', 'unit', 'merek', 'model', 'tinta', 'ftp', 'status']);

            if ($cari !== '') {
                // Tanda % dan _ dari pengguna dicari sebagai huruf biasa.
                $pola = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($cari)).'%';
                $kueri->where(function ($q) use ($pola) {
                    foreach (['serial', 'unit', 'merek', 'model', 'tinta', 'ftp'] as $kolom) {
                        $q->orWhereRaw("lower(cast($kolom as text)) like ? escape '!'", [$pola]);
                    }
                });
            }

            // Nama kolom hanya diambil dari daftar di atas, bukan langsung dari pengguna.
            if ($urut !== null && isset(self::KOLOM[$urut])) {
                $arah = $arah === 'turun' ? 'desc' : 'asc';
                if ($urut === 'mp') {
                    // Masa pakai terpendek = FTP terbaru, jadi arahnya dibalik.
                    $kueri->orderByRaw('case when ftp is null then 1 else 0 end')->orderByRaw('ftp '.($arah === 'asc' ? 'desc' : 'asc'));
                } else {
                    $nilai = $urut === 'ftp' ? 'ftp' : "lower(cast($urut as text))";
                    $kueri->orderByRaw("case when $urut is null then 1 else 0 end")->orderByRaw("$nilai $arah");
                }
            }
            $kueri->orderByRaw('lower(cast(unit as text))')->orderByRaw('lower(cast(serial as text))');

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

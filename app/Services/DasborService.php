<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Angka dasbor (skill glaravel-aturan-bisnis). Hanya membaca database.
 * Identitas perangkat diambil dari view *_public_data yang sudah disamarkan.
 */
class DasborService
{
    public function dariDatabase(CarbonImmutable $hariIni): array
    {
        return DB::transaction(function () use ($hariIni) {
            if (DB::connection()->getDriverName() === 'pgsql') {
                DB::statement('SET TRANSACTION READ ONLY');
            }

            return $this->hitung(
                DB::table('computers_public_data')->get(['id', 'tahun', 'pengguna']),
                DB::table('printers_public_data')->get(['id', 'unit', 'ftp']),
                DB::table('maintenance_public_data')
                    ->orderByDesc('tanggal')
                    ->orderByDesc('created_at')
                    ->get(['computer_id', 'printer_id', 'tanggal', 'nama_aset', 'kegiatan', 'kondisi', 'keterangan', 'jadwal']),
                $this->jumlahArsip('computers'),
                $this->jumlahArsip('printers'),
                $hariIni,
            );
        });
    }

    /**
     * @param  Collection<int, object>  $maintenance  urut dari yang terbaru
     */
    public function hitung(
        Collection $komputer,
        Collection $printer,
        Collection $maintenance,
        int $arsipKomputer,
        int $arsipPrinter,
        CarbonImmutable $hariIni,
    ): array {
        $aktif = [];
        foreach ($komputer as $k) {
            $aktif['k'.$k->id] = 'komputer';
        }
        foreach ($printer as $p) {
            $aktif['p'.$p->id] = 'printer';
        }

        $kunci = fn (object $m): string => $m->computer_id ? 'k'.$m->computer_id : 'p'.$m->printer_id;
        $terbaru = $maintenance->unique($kunci)->keyBy($kunci);
        $perawatanTerbaru = $maintenance->where('kegiatan', 'Perawatan')->unique($kunci);

        $kondisi = [];
        foreach (['Baik', 'Perlu Perhatian', 'Rusak', 'Belum Ada Data'] as $nama) {
            $kondisi[$nama] = ['komputer' => 0, 'printer' => 0];
        }
        foreach ($aktif as $id => $jenis) {
            $nilai = $terbaru->get($id)?->kondisi;
            $kondisi[isset($kondisi[$nilai]) ? $nilai : 'Belum Ada Data'][$jenis]++;
        }
        $baik = $kondisi['Baik']['komputer'] + $kondisi['Baik']['printer'];
        $kondisi['Rusak']['komputer'] += $arsipKomputer;
        $kondisi['Rusak']['printer'] += $arsipPrinter;

        $jadwal = $perawatanTerbaru
            ->filter(fn (object $m) => $m->jadwal && isset($aktif[$kunci($m)]))
            ->sortBy('jadwal')
            ->values()
            ->map(function (object $m) use ($hariIni) {
                $tanggal = CarbonImmutable::parse($m->jadwal, $hariIni->timezone)->startOfDay();
                $selisih = (int) round($hariIni->startOfDay()->diffInDays($tanggal, false));
                $jenis = $m->computer_id ? 'Komputer' : 'Printer';

                return [
                    'nama' => $this->namaAset($m),
                    'selisih' => $selisih,
                    'keterangan' => $jenis.' · '.match (true) {
                        $selisih < 0 => 'Terlambat '.abs($selisih).' hari',
                        $selisih === 0 => 'Hari ini',
                        default => $selisih.' hari lagi',
                    },
                    'warna' => match (true) {
                        $selisih < 0 => 'text-bad',
                        $selisih <= 30 => 'text-warn',
                        default => 'text-muted',
                    },
                    'tanggal' => $this->tanggalPendek($m->jadwal),
                ];
            });

        $perawatan = $maintenance->where('kegiatan', 'Perawatan')->count();
        $perbaikan = $maintenance->where('kegiatan', 'Perbaikan')->count();
        $komputerBaru = $komputer->where('tahun', $hariIni->year)->count();
        $printerBaru = $printer->filter(fn (object $p) => str_starts_with((string) $p->ftp, $hariIni->year.'-'))->count();

        return [
            'tanggal' => $hariIni->locale('id')->translatedFormat('l, j F Y'),
            'ringkasan' => [
                $this->kartu('Komputer', 'Total Komputer', 'device-desktop', 'text-ink', $komputer->count(), "{$komputerBaru} baru tahun ini · {$arsipKomputer} arsip"),
                $this->kartu('Printer', 'Total Printer', 'printer', 'text-ink', $printer->count(), "{$printerBaru} baru tahun ini · {$arsipPrinter} arsip"),
                $this->kartu('Maintenance', 'Riwayat Maintenance', 'tool', 'text-warn', $maintenance->count(), "{$perawatan} perawatan · {$perbaikan} perbaikan"),
                $this->kartu('Kondisi baik', 'Kondisi Baik', 'circle-check', 'text-ok', $baik, 'dari '.count($aktif).' perangkat aktif'),
            ],
            'unit' => $this->perUnit($komputer, $printer),
            'ringkasanJadwal' => [
                ['label' => 'Terlambat', 'nilai' => $jadwal->where('selisih', '<', 0)->count(), 'warna' => 'text-bad'],
                ['label' => '≤ 30 hari', 'nilai' => $jadwal->whereBetween('selisih', [0, 30])->count(), 'warna' => 'text-warn'],
                ['label' => 'Terjadwal', 'nilai' => $jadwal->where('selisih', '>', 30)->count(), 'warna' => 'text-ink'],
            ],
            'jadwal' => $jadwal->all(),
            'aktivitas' => $maintenance->take(25)->values()->map(fn (object $m) => [
                'nama' => $this->namaAset($m),
                'keterangan' => implode(' · ', array_filter([$m->kegiatan, $m->keterangan])),
                'kondisi' => $m->kondisi ?: 'Belum dicatat',
                'warna' => match ($m->kondisi) {
                    'Baik' => 'text-ok',
                    'Perlu Perhatian' => 'text-warn',
                    'Rusak' => 'text-bad',
                    default => 'text-muted',
                },
                'tanggal' => $this->tanggalPendek($m->tanggal),
            ])->all(),
            'kondisi' => [
                ['nama' => 'Baik', 'titik' => 'bg-ok', ...$kondisi['Baik']],
                ['nama' => 'Perlu Perhatian', 'titik' => 'bg-warn', ...$kondisi['Perlu Perhatian']],
                ['nama' => 'Rusak (termasuk arsip)', 'titik' => 'bg-bad', ...$kondisi['Rusak']],
                ['nama' => 'Belum Ada Data', 'titik' => 'bg-muted', ...$kondisi['Belum Ada Data']],
            ],
        ];
    }

    private function jumlahArsip(string $tabel): int
    {
        return DB::table($tabel)
            ->where(fn ($q) => $q->whereNotNull('archived_at')->orWhereRaw("lower(coalesce(status, '')) = 'arsip'"))
            ->count();
    }

    private function kartu(string $label, string $judul, string $ikon, string $warna, int $nilai, string $rincian): array
    {
        return compact('label', 'judul', 'ikon', 'warna', 'nilai', 'rincian');
    }

    /** Unit = bagian sebelum "-". Komputer tanpa "-" tidak masuk rekap unit. */
    private function perUnit(Collection $komputer, Collection $printer): array
    {
        $unit = [];
        $tambah = function (string $teks, string $jenis) use (&$unit): void {
            $nama = mb_strtoupper(trim(explode('-', $teks)[0]));
            if ($nama === '' || str_contains($nama, '*')) {
                return;
            }
            $unit[$nama] ??= ['nama' => $nama, 'komputer' => 0, 'printer' => 0];
            $unit[$nama][$jenis]++;
        };

        foreach ($komputer as $k) {
            if (str_contains((string) $k->pengguna, '-')) {
                $tambah((string) $k->pengguna, 'komputer');
            }
        }
        foreach ($printer as $p) {
            $tambah((string) $p->unit, 'printer');
        }
        ksort($unit);

        return array_values($unit);
    }

    private function namaAset(object $m): string
    {
        $nama = $m->nama_aset ?: 'Tanpa nama';

        return $m->computer_id ? $nama : 'Printer '.$nama;
    }

    private function tanggalPendek(?string $tanggal): string
    {
        return $tanggal ? CarbonImmutable::parse($tanggal)->locale('id')->translatedFormat('j M') : '-';
    }
}

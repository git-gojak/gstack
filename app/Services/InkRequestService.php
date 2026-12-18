<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Pengajuan tinta (PRD F9, hanya Admin). Hitung kebutuhan tinta dari printer aktif,
 * bagi ke 4 tahap pembelian, dan daftar printer yang tidak terhitung.
 * Hanya membaca database; tidak menulis apa pun. Lihat skill `glaravel-aturan-bisnis`.
 */
class InkRequestService
{
    public const WARNA = ['BK', 'C', 'M', 'Y'];

    /**
     * @return array{
     *     rincian: list<array{unit: string, tipe: string, printer: int, jumlah: array<string, int>, botol: int, biaya: int, tahap: list<array<string, int>>}>,
     *     rekap: list<array{tipe: string, printer: int, jumlah: array<string, int>, botol: int, biaya: int}>,
     *     tahap: list<array{nama: string, biaya: int, persen: float, rincian: list<array{tipe: string, jumlah: array<string, int>, botol: int, biaya: int}>}>,
     *     tidak_terhitung: list<array{unit: string, serial: string, tinta: string, alasan: string}>,
     *     printer_aktif: int, printer_terhitung: int, total_botol: int, total_biaya: int,
     * }
     */
    public function hitung(): array
    {
        $harga = config('glaravel.tinta.harga');
        $botolPerPrinter = config('glaravel.tinta.botol_per_printer');
        $jumlahTahap = (int) config('glaravel.tinta.jumlah_tahap');

        $printer = DB::table('printers')->get(['unit', 'tinta', 'serial', 'status']);
        $aktif = $printer->reject(fn ($p) => mb_strtolower(trim((string) $p->status)) === 'arsip');

        $grup = [];
        $tidakTerhitung = [];

        foreach ($aktif as $p) {
            $unit = trim((string) $p->unit);
            $tipe = $this->normalisasiTipe($p->tinta);

            if ($unit === '' || $tipe === null) {
                $alasan = match (true) {
                    $unit === '' && $tipe === null => 'Unit dan tipe tinta belum valid',
                    $unit === '' => 'Nama unit kosong',
                    default => 'Tipe tinta tidak dikenali',
                };

                $tidakTerhitung[] = [
                    'unit' => $unit !== '' ? $unit : '(Unit kosong)',
                    'serial' => $p->serial ?: '-',
                    'tinta' => $p->tinta ?: '(Tipe tinta tidak dikenali)',
                    'alasan' => $alasan,
                ];

                continue;
            }

            $kunci = $unit.'||'.$tipe;
            if (! isset($grup[$kunci])) {
                $grup[$kunci] = [
                    'unit' => $unit,
                    'tipe' => $tipe,
                    'printer' => 0,
                    'jumlah' => array_fill_keys(self::WARNA, 0),
                    'tahap' => array_fill(0, $jumlahTahap, array_fill_keys(self::WARNA, 0)),
                ];
            }

            $grup[$kunci]['printer']++;
            foreach (self::WARNA as $warna) {
                $grup[$kunci]['jumlah'][$warna] += (int) $botolPerPrinter[$warna];
            }
        }

        $rincian = array_values($grup);
        usort($rincian, fn ($a, $b) => [mb_strtolower($a['unit']), $a['tipe']] <=> [mb_strtolower($b['unit']), $b['tipe']]);

        // Bagi ke tahap: botol demi botol, urutan warna BK-C-M-Y lalu urutan baris.
        // Pilih tahap dengan jumlah botol (tipe + warna itu) paling sedikit; seri → biaya tahap
        // terkecil; masih seri → tahap paling awal.
        $biayaTahap = array_fill(0, $jumlahTahap, 0);
        $hitungTipeWarna = [];

        foreach (self::WARNA as $warna) {
            foreach ($rincian as &$baris) {
                $kunciTipeWarna = $baris['tipe'].'||'.$warna;
                $hitungTipeWarna[$kunciTipeWarna] ??= array_fill(0, $jumlahTahap, 0);
                $hargaSatuan = (int) $harga[$baris['tipe']][$warna];

                for ($i = 0; $i < $baris['jumlah'][$warna]; $i++) {
                    $pilih = 0;
                    for ($j = 1; $j < $jumlahTahap; $j++) {
                        if ($hitungTipeWarna[$kunciTipeWarna][$j] < $hitungTipeWarna[$kunciTipeWarna][$pilih]
                            || ($hitungTipeWarna[$kunciTipeWarna][$j] === $hitungTipeWarna[$kunciTipeWarna][$pilih] && $biayaTahap[$j] < $biayaTahap[$pilih])) {
                            $pilih = $j;
                        }
                    }

                    $baris['tahap'][$pilih][$warna]++;
                    $hitungTipeWarna[$kunciTipeWarna][$pilih]++;
                    $biayaTahap[$pilih] += $hargaSatuan;
                }
            }
            unset($baris);
        }

        foreach ($rincian as &$baris) {
            $baris['botol'] = array_sum($baris['jumlah']);
            $baris['biaya'] = $this->biaya($baris['jumlah'], $harga[$baris['tipe']]);
        }
        unset($baris);

        $rekap = $this->rekapPerTipe($rincian, $harga);
        $totalBiaya = array_sum(array_column($rekap, 'biaya'));

        $tahap = [];
        for ($i = 0; $i < $jumlahTahap; $i++) {
            $rincianTahap = $this->rekapPerTipe(array_map(fn ($b) => ['tipe' => $b['tipe'], 'jumlah' => $b['tahap'][$i]], $rincian), $harga, denganPrinter: false);

            $tahap[] = [
                'nama' => 'Tahap '.($i + 1),
                'biaya' => $biayaTahap[$i],
                'persen' => $totalBiaya > 0 ? round($biayaTahap[$i] / $totalBiaya * 100, 2) : 0.0,
                'rincian' => $rincianTahap,
            ];
        }

        return [
            'rincian' => $rincian,
            'rekap' => $rekap,
            'tahap' => $tahap,
            'tidak_terhitung' => $tidakTerhitung,
            'printer_aktif' => $aktif->count(),
            'printer_terhitung' => array_sum(array_column($rincian, 'printer')),
            'total_botol' => array_sum(array_column($rekap, 'botol')),
            'total_biaya' => $totalBiaya,
        ];
    }

    public static function rupiah(int $nilai): string
    {
        return 'Rp'.number_format($nilai, 0, ',', '.');
    }

    /** Tepat satu dari 001, 003, 664 di teks; selain itu (kosong/ganda/tidak dikenali) dianggap tidak valid. */
    private function normalisasiTipe(?string $teks): ?string
    {
        preg_match_all('/\b(001|003|664)\b/', (string) $teks, $cocok);
        $unik = array_values(array_unique($cocok[1]));

        return count($unik) === 1 ? $unik[0] : null;
    }

    /** @param  array<string, int>  $jumlah  @param  array<string, int>  $hargaTipe */
    private function biaya(array $jumlah, array $hargaTipe): int
    {
        $total = 0;
        foreach (self::WARNA as $warna) {
            $total += $jumlah[$warna] * $hargaTipe[$warna];
        }

        return $total;
    }

    /**
     * @param  list<array{tipe: string, jumlah: array<string, int>, printer?: int}>  $baris
     * @param  array<string, array<string, int>>  $harga
     * @return list<array{tipe: string, printer: int, jumlah: array<string, int>, botol: int, biaya: int}>
     */
    private function rekapPerTipe(array $baris, array $harga, bool $denganPrinter = true): array
    {
        $rekap = [];
        foreach ($baris as $b) {
            $rekap[$b['tipe']] ??= ['tipe' => $b['tipe'], 'printer' => 0, 'jumlah' => array_fill_keys(self::WARNA, 0)];
            $rekap[$b['tipe']]['printer'] += $denganPrinter ? $b['printer'] : 0;
            foreach (self::WARNA as $warna) {
                $rekap[$b['tipe']]['jumlah'][$warna] += $b['jumlah'][$warna];
            }
        }

        foreach ($rekap as &$r) {
            $r['botol'] = array_sum($r['jumlah']);
            $r['biaya'] = $this->biaya($r['jumlah'], $harga[$r['tipe']]);
        }
        unset($r);

        $hasil = array_values($rekap);
        usort($hasil, fn ($a, $b) => $a['tipe'] <=> $b['tipe']);

        return $hasil;
    }
}

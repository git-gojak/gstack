<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Pindai QR (PRD F7, bagian pindai): cocokkan teks QR dengan serial komputer dulu,
 * lalu printer. Publik melihat data tersamar + riwayat; Admin melihat data penuh.
 * Hanya membaca database.
 */
class QrLookupService
{
    /** Jenis => [tabel, tabel publik, kolom nama/unit, kolom id di maintenance]. */
    private const JENIS = [
        'komputer' => ['computers', 'computers_public_data', 'komputer', 'computer_id'],
        'printer' => ['printers', 'printers_public_data', 'unit', 'printer_id'],
    ];

    /**
     * @return array{jenis: string, id: string, arsip: bool, data: object, riwayat: Collection<int, object>}|null
     */
    public function cari(string $teksQR, bool $admin): ?array
    {
        $serial = mb_substr(trim($teksQR), 0, 200);
        if ($serial === '') {
            return null;
        }

        foreach (self::JENIS as $jenis => [$tabel, $tabelPublik, $kolomNama, $kolomId]) {
            $pokok = DB::table($tabel)->whereRaw('lower(btrim(serial)) = ?', [mb_strtolower($serial)])->first();
            if (! $pokok) {
                continue;
            }

            $sumber = $admin ? $tabel : $tabelPublik;
            $data = DB::table($sumber)->where('id', $pokok->id)->first();
            if (! $data) {
                // Perangkat ada tapi tidak muncul di tampilan publik (mis. baru saja diarsipkan).
                continue;
            }

            return [
                'jenis' => $jenis,
                'id' => (string) $pokok->id,
                'arsip' => strtolower((string) $pokok->status) === 'arsip',
                'data' => $data,
                'riwayat' => $this->riwayat($jenis, (string) $pokok->id, $admin),
            ];
        }

        return null;
    }

    /** @return Collection<int, object> */
    private function riwayat(string $jenis, string $id, bool $admin): Collection
    {
        [, , , $kolomId] = self::JENIS[$jenis];
        $sumber = $admin ? 'maintenance' : 'maintenance_public_data';

        return DB::table($sumber)
            ->where($kolomId, $id)
            ->orderByDesc('tanggal')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get(['tanggal', 'kegiatan', 'kondisi', 'keterangan', 'teknisi']);
    }
}

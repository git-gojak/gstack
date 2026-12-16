<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as PdfResponse;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Stiker QR (PRD F7, Tahap 2): QR + serial + nama/unit, A4 10x11, 18,8x25,5 mm.
 * Isi QR = serial, supaya stiker yang sudah tercetak tetap bisa dipindai.
 * Hanya membaca database; tidak menulis apa pun.
 */
class QrStickerService
{
    /** Jenis dari URL => [tabel, kolom nama/unit, label jenis]. */
    public const JENIS = [
        'komputer' => ['computers', 'komputer', 'Komputer'],
        'printer' => ['printers', 'unit', 'Printer'],
    ];

    /**
     * Ambil baris yang dipilih untuk dicetak, urut sesuai nama/unit.
     *
     * @param  list<string>  $id
     * @return Collection<int, array{serial: string, label: string}>
     */
    public function ambil(string $jenis, array $id): Collection
    {
        [$tabel, $kolomNama] = self::JENIS[$jenis];

        return DB::table($tabel)
            ->whereIn('id', $id)
            ->orderByRaw("lower(cast($kolomNama as text))")
            ->get(['serial', $kolomNama.' as nama'])
            ->map(fn ($baris) => [
                'serial' => trim((string) $baris->serial),
                'label' => trim((string) $baris->nama),
            ])
            ->filter(fn (array $item) => $item['serial'] !== '' && $item['label'] !== '')
            ->values();
    }

    /**
     * Buat PDF stiker A4. $baris dari method ambil(), sudah difilter tidak kosong.
     *
     * @param  Collection<int, array{serial: string, label: string}>  $baris
     */
    public function buatPdf(Collection $baris): PdfResponse
    {
        $atur = config('glaravel.qr_stiker');

        $item = $baris->map(fn (array $data) => [
            ...$data,
            'qr' => $this->buatQR($data['serial'], (int) $atur['ukuran_qr_px'], (int) $atur['margin_qr_px']),
        ]);

        $perHalaman = (int) $atur['kolom'] * (int) $atur['baris_per_halaman'];

        return Pdf::loadView('pdf.qr-stiker', [
            // values() dua kali: reset indeks per halaman (posisi 0..n dipakai untuk hitung kolom/baris di view).
            'halaman' => $item->chunk(max($perHalaman, 1))->map(fn ($c) => $c->values())->values(),
            'atur' => $atur,
        ])->setPaper('a4', 'portrait');
    }

    private function buatQR(string $serial, int $ukuran, int $margin): string
    {
        $qrCode = new QrCode(
            data: $serial,
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: $ukuran,
            margin: $margin,
        );

        return (new PngWriter())->write($qrCode)->getDataUri();
    }
}

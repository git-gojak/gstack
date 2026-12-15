<?php

namespace App\Http\Controllers;

use App\Services\QrStickerService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * Cetak stiker QR A4 untuk komputer/printer terpilih (PRD F7, Tahap 2).
 * Hanya membaca database; tidak ada perubahan data.
 */
class QrController extends Controller
{
    public function __construct(private QrStickerService $qr) {}

    public function cetak(Request $request): Response
    {
        $maks = (int) config('glaravel.qr_stiker.maks_pilihan');

        $data = $request->validate([
            'jenis' => ['required', Rule::in(array_keys(QrStickerService::JENIS))],
            'id' => ['required', 'array', 'min:1', 'max:'.$maks],
            'id.*' => ['uuid'],
        ], [
            'jenis.required' => 'Jenis perangkat tidak valid.',
            'id.required' => 'Pilih minimal satu perangkat.',
            'id.max' => 'Paling banyak '.$maks.' perangkat sekali cetak.',
        ]);

        $baris = $this->qr->ambil($data['jenis'], $data['id']);
        abort_if($baris->isEmpty(), 404, 'Data perangkat terpilih sudah tidak tersedia. Muat ulang halaman.');

        [, , $label] = QrStickerService::JENIS[$data['jenis']];
        $namaFile = 'Stiker-QR-'.$label.'-'.now('Asia/Jakarta')->format('Ymd-His').'.pdf';

        return $this->qr->buatPdf($baris)->download($namaFile);
    }
}

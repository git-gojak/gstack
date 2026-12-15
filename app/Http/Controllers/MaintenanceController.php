<?php

namespace App\Http\Controllers;

use App\Services\MaintenanceService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Throwable;

class MaintenanceController extends Controller
{
    public function __invoke(Request $request, MaintenanceService $maintenance): View
    {
        $teks = fn (string $nama) => is_string($request->query($nama)) ? trim($request->query($nama)) : '';

        $cari = mb_substr($teks('q'), 0, 100);
        $urut = isset(MaintenanceService::KOLOM[$teks('urut')]) ? $teks('urut') : null;
        $arah = $teks('arah') === 'turun' ? 'turun' : 'naik';
        $per = in_array($teks('per'), MaintenanceService::PER_HALAMAN, true) ? $teks('per') : '10';
        $admin = $request->user() !== null;
        $sekarang = CarbonImmutable::now('Asia/Jakarta');

        $data = [
            'cari' => $cari,
            'urut' => $urut,
            'arah' => $arah,
            'per' => $per,
            'admin' => $admin,
            'diperbarui' => $sekarang->locale('id')->translatedFormat('j M Y, H.i'),
            'galat' => false,
        ];

        try {
            $hasil = $maintenance->daftar($admin, $cari, $urut, $arah, $per, (int) $teks('hal'));
            $hasil['baris']->withPath(route('maintenance'))->appends(array_filter([
                'q' => $cari,
                'urut' => $urut,
                'arah' => $urut ? $arah : null,
                'per' => $per === '10' ? null : $per,
            ]));

            return view('maintenance.index', [...$data, ...$hasil]);
        } catch (Throwable $e) {
            report($e);

            return view('maintenance.index', [...$data, 'galat' => true]);
        }
    }
}

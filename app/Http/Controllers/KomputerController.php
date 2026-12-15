<?php

namespace App\Http\Controllers;

use App\Services\KomputerService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Throwable;

class KomputerController extends Controller
{
    public function __invoke(Request $request, KomputerService $komputer): View
    {
        $teks = fn (string $nama) => is_string($request->query($nama)) ? trim($request->query($nama)) : '';

        $cari = mb_substr($teks('q'), 0, 100);
        $urut = isset(KomputerService::KOLOM[$teks('urut')]) ? $teks('urut') : null;
        $arah = $teks('arah') === 'turun' ? 'turun' : 'naik';
        $per = in_array($teks('per'), KomputerService::PER_HALAMAN, true) ? $teks('per') : '10';
        $admin = $request->user() !== null;
        $denganArsip = $admin && $teks('arsip') === '1';

        $data = [
            'cari' => $cari,
            'urut' => $urut,
            'arah' => $arah,
            'per' => $per,
            'admin' => $admin,
            'denganArsip' => $denganArsip,
            'diperbarui' => CarbonImmutable::now('Asia/Jakarta')->locale('id')->translatedFormat('j M Y, H.i'),
            'galat' => false,
        ];

        try {
            $hasil = $komputer->daftar($admin, $denganArsip, $cari, $urut, $arah, $per, (int) $teks('hal'));
            $hasil['baris']->withPath(route('komputer'))->appends(array_filter([
                'q' => $cari,
                'urut' => $urut,
                'arah' => $urut ? $arah : null,
                'per' => $per === '10' ? null : $per,
                'arsip' => $denganArsip ? '1' : null,
            ]));

            return view('komputer.index', [...$data, ...$hasil]);
        } catch (Throwable $e) {
            report($e);

            return view('komputer.index', [...$data, 'galat' => true]);
        }
    }
}

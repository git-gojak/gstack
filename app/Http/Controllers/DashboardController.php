<?php

namespace App\Http\Controllers;

use App\Services\DasborService;
use App\Support\DataContoh;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Throwable;

class DashboardController extends Controller
{
    public function __invoke(DasborService $dasbor): View
    {
        if (config('glaravel.sumber_data') !== 'database') {
            return view('dashboard.index', ['sumber' => 'Data contoh', 'galat' => false, ...DataContoh::dasbor()]);
        }

        $hariIni = CarbonImmutable::now('Asia/Jakarta');

        try {
            return view('dashboard.index', ['sumber' => 'Database contoh', 'galat' => false, ...$dasbor->dariDatabase($hariIni)]);
        } catch (Throwable $e) {
            report($e);

            return view('dashboard.index', [
                'sumber' => 'Database contoh',
                'galat' => true,
                'tanggal' => $hariIni->locale('id')->translatedFormat('l, j F Y'),
            ]);
        }
    }
}

<?php

namespace App\Http\Controllers;

use App\Services\InkRequestService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;

/**
 * Pengajuan tinta (PRD F9, hanya Admin). Hanya membaca database.
 */
class InkRequestController extends Controller
{
    public function __construct(private InkRequestService $tinta) {}

    public function index(): View
    {
        return view('tinta.index', $this->tinta->hitung());
    }

    public function pdf(): Response
    {
        $data = $this->tinta->hitung();
        $namaFile = 'Pengajuan-Tinta-'.now('Asia/Jakarta')->format('Ymd-His').'.pdf';

        return Pdf::loadView('pdf.tinta', $data)->setPaper('a4', 'portrait')->download($namaFile);
    }
}

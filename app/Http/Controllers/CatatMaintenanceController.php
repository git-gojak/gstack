<?php

namespace App\Http\Controllers;

use App\Services\CatatMaintenanceService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class CatatMaintenanceController extends Controller
{
    public function __construct(private CatatMaintenanceService $catat) {}

    public function create(): View
    {
        try {
            $perangkat = $this->catat->perangkat();
        } catch (Throwable $e) {
            report($e);
            $perangkat = null;
        }

        return view('maintenance.catat', [
            'perangkat' => $perangkat,
            'hariIni' => CarbonImmutable::now('Asia/Jakarta')->toDateString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $isian = $request->validate([
            'perangkat' => ['required', 'string', 'regex:/^(komputer|printer):[0-9a-fA-F-]{36}$/'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'kegiatan' => ['required', Rule::in(CatatMaintenanceService::KEGIATAN)],
            'kerusakan' => ['nullable', 'required_if:kegiatan,Perbaikan', Rule::in(CatatMaintenanceService::KERUSAKAN)],
            'keterangan' => ['required', 'string', 'max:500'],
            'kondisi' => ['required', Rule::in(CatatMaintenanceService::KONDISI)],
            'refill' => ['required', Rule::in(array_keys(CatatMaintenanceService::REFILL))],
            'teknisi' => ['required', Rule::in(CatatMaintenanceService::PENANGANAN)],
        ], [
            'perangkat.*' => 'Pilih perangkat dulu.',
            'tanggal.*' => 'Isi tanggal yang benar.',
            'kerusakan.*' => 'Pilih jenis kerusakan Hardware atau Software.',
            'keterangan.required' => 'Keterangan wajib diisi.',
            'keterangan.max' => 'Keterangan paling panjang 500 huruf.',
            'kondisi.*' => 'Pilih kondisi perangkat.',
        ]);

        try {
            $hasil = $this->catat->simpan($request->user()->id, $isian);
        } catch (ValidationException|HttpExceptionInterface $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);

            return back()->withInput()->withErrors(['simpan' => 'Gagal menyimpan. Cek daftar riwayat dulu sebelum mencoba lagi.']);
        }

        $pesan = 'Catatan '.$hasil['nama'].' tersimpan.';
        if ($hasil['jadwal']) {
            $pesan .= ' Jadwal berikutnya '.CarbonImmutable::parse($hasil['jadwal'])->locale('id')->translatedFormat('j M Y').'.';
        }

        return redirect()->route('maintenance')->with('pesan', $pesan);
    }
}

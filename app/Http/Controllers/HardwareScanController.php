<?php

namespace App\Http\Controllers;

use App\Services\HardwareScanService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Hardware Scanner (PRD F10): pindai spesifikasi komputer memakai skrip lokal
 * (log.ps1 / log.sh), bandingkan dengan data lama, lalu simpan. Khusus Admin.
 */
class HardwareScanController extends Controller
{
    public function __construct(private HardwareScanService $scan) {}

    public function index(): View
    {
        return view('hardware-scan.index');
    }

    /** Dipanggil lewat JavaScript untuk membandingkan hasil pindai dengan data yang sudah ada. */
    public function cek(Request $request, string $serial): JsonResponse
    {
        $komputer = $this->scan->cariSerial($serial);

        return response()->json([
            'ada' => $komputer !== null,
            'komputer' => $komputer,
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $serial = trim((string) $request->input('serial'));
        $ada = $serial !== '' ? $this->scan->cariSerial($serial) : null;

        $isian = $request->validate([
            'scan_id' => ['required', 'string', 'max:200'],
            'serial' => ['required', 'string', 'max:200'],
            'komputer' => ['nullable', 'string', 'max:200'],
            'merek' => ['nullable', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:100'],
            'cpu' => ['nullable', 'string', 'max:200'],
            'core' => ['nullable', 'integer', 'min:0', 'max:256'],
            'thread' => ['nullable', 'integer', 'min:0', 'max:512'],
            'ram' => ['nullable', 'string', 'max:200'],
            'storage' => ['nullable', 'string', 'max:300'],
            'gpu' => ['nullable', 'string', 'max:300'],
            'os' => ['nullable', 'string', 'max:150'],
            'pengguna' => ['required', 'string', 'max:150'],
            'tahun' => [$ada ? 'nullable' : 'required', 'integer', 'min:1990', 'max:'.(now()->year + 1)],
            'scan_terakhir' => ['nullable', 'string', 'max:40'],
        ], [
            'scan_id.required' => 'Data pemindaian tidak lengkap. Pindai ulang perangkat.',
            'serial.required' => 'Serial perangkat tidak terbaca. Pindai ulang perangkat.',
            'pengguna.required' => 'Pengguna wajib diisi.',
            'tahun.required' => 'Tahun perolehan wajib diisi untuk komputer baru.',
            'tahun.integer' => 'Tahun perolehan tidak valid.',
        ]);

        try {
            $hasil = $this->scan->simpan($request->user()->id, $isian);
        } catch (ValidationException|HttpExceptionInterface $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);

            return back()->withInput()->withErrors(['simpan' => 'Gagal menyimpan hasil pemindaian. Pindai ulang lalu coba lagi.']);
        }

        $pesan = 'Hasil pindai '.$hasil['komputer'].' tersimpan'.($hasil['ada_perubahan'] ? ', status diubah menjadi Ada Perubahan.' : '.');

        return redirect()->route('hardware-scan.index')->with('pesan', $pesan);
    }
}

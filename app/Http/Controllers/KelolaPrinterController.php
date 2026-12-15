<?php

namespace App\Http\Controllers;

use App\Services\KelolaPrinterService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Throwable;

class KelolaPrinterController extends Controller
{
    public function __construct(private KelolaPrinterService $kelola) {}

    public function create(): View
    {
        return view('printer.form', ['printer' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'serial' => ['required', 'string', 'max:100', Rule::unique('printers', 'serial')],
            ...$this->aturan(),
        ], $this->pesan());

        try {
            $this->kelola->tambah($request->user()->id, $data);
        } catch (UniqueConstraintViolationException) {
            return back()->withInput()->withErrors(['serial' => 'Serial sudah terdaftar.']);
        } catch (Throwable $e) {
            report($e);

            return back()->withInput()->withErrors(['simpan' => 'Gagal menyimpan. Cek daftar printer dulu sebelum mencoba lagi.']);
        }

        return redirect()->route('printer')->with('pesan', 'Printer '.$data['serial'].' ditambahkan.');
    }

    public function edit(string $id): View
    {
        $printer = $this->kelola->cari($id);
        abort_if($printer === null || strtolower((string) $printer->status) === 'arsip', 404);

        return view('printer.form', ['printer' => $printer]);
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $printer = $this->kelola->cari($id);
        abort_if($printer === null, 404);

        // Serial tidak bisa diubah dari formulir.
        $data = $request->validate($this->aturan(), $this->pesan());

        try {
            $berhasil = $this->kelola->ubah($request->user()->id, $id, $data);
        } catch (Throwable $e) {
            report($e);

            return back()->withInput()->withErrors(['simpan' => 'Gagal menyimpan. Cek daftar printer dulu sebelum mencoba lagi.']);
        }
        abort_unless($berhasil, 404);

        return redirect()->route('printer')->with('pesan', 'Printer '.$printer->serial.' diperbarui.');
    }

    public function arsip(Request $request, string $id): RedirectResponse
    {
        return $this->ubahStatus($request, $id, true, 'diarsipkan');
    }

    public function aktifkan(Request $request, string $id): RedirectResponse
    {
        return $this->ubahStatus($request, $id, false, 'diaktifkan lagi');
    }

    private function ubahStatus(Request $request, string $id, bool $arsip, string $hasil): RedirectResponse
    {
        $printer = $this->kelola->cari($id);
        abort_if($printer === null, 404);

        try {
            $berhasil = $this->kelola->arsipkan($request->user()->id, $id, $arsip);
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('printer')->with('pesan', 'Gagal memproses. Coba lagi sebentar lagi.');
        }

        // Sudah dalam keadaan itu (mis. dobel ketuk): tidak ada yang berubah.
        return redirect()->route('printer')->with('pesan', $berhasil
            ? 'Printer '.$printer->serial.' '.$hasil.'.'
            : 'Printer '.$printer->serial.' sudah '.($arsip ? 'diarsipkan' : 'aktif').'.');
    }

    /** @return array<string, list<mixed>> */
    private function aturan(): array
    {
        $teks = ['nullable', 'string', 'max:100'];

        return [
            'unit' => $teks,
            'merek' => $teks,
            'model' => $teks,
            'tinta' => $teks,
            'ftp' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1990-01-01', 'before_or_equal:'.now('Asia/Jakarta')->toDateString()],
        ];
    }

    /** @return array<string, string> */
    private function pesan(): array
    {
        $pesan = [
            'serial.required' => 'Serial wajib diisi.',
            'serial.unique' => 'Serial sudah terdaftar.',
            'serial.max' => 'Serial paling panjang 100 huruf.',
            'ftp.*' => 'Isi Tanggal FTP yang benar (tidak boleh di masa depan).',
        ];
        foreach (['unit', 'merek', 'model', 'tinta'] as $kolom) {
            $pesan[$kolom.'.max'] = 'Terlalu panjang (paling banyak 100 huruf).';
        }

        return $pesan;
    }
}

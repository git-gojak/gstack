<?php

namespace App\Http\Controllers;

use App\Services\KelolaKomputerService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Throwable;

class KelolaKomputerController extends Controller
{
    public function __construct(private KelolaKomputerService $kelola) {}

    public function create(): View
    {
        return view('komputer.form', ['komputer' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'serial' => ['required', 'string', 'max:100', Rule::unique('computers', 'serial')],
            ...$this->aturan(),
        ], $this->pesan());

        try {
            $this->kelola->tambah($request->user()->id, $data);
        } catch (UniqueConstraintViolationException) {
            return back()->withInput()->withErrors(['serial' => 'Serial sudah terdaftar.']);
        } catch (Throwable $e) {
            report($e);

            return back()->withInput()->withErrors(['simpan' => 'Gagal menyimpan. Cek daftar komputer dulu sebelum mencoba lagi.']);
        }

        return redirect()->route('komputer')->with('pesan', 'Komputer '.$data['komputer'].' ditambahkan.');
    }

    public function edit(string $id): View
    {
        $komputer = $this->kelola->cari($id);
        abort_if($komputer === null || strtolower((string) $komputer->status) === 'arsip', 404);

        return view('komputer.form', ['komputer' => $komputer]);
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        // Serial tidak bisa diubah dari formulir.
        $data = $request->validate($this->aturan(), $this->pesan());

        try {
            $berhasil = $this->kelola->ubah($request->user()->id, $id, $data);
        } catch (Throwable $e) {
            report($e);

            return back()->withInput()->withErrors(['simpan' => 'Gagal menyimpan. Cek daftar komputer dulu sebelum mencoba lagi.']);
        }
        abort_unless($berhasil, 404);

        return redirect()->route('komputer')->with('pesan', 'Komputer '.$data['komputer'].' diperbarui.');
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
        $komputer = $this->kelola->cari($id);
        abort_if($komputer === null, 404);

        try {
            $berhasil = $this->kelola->arsipkan($request->user()->id, $id, $arsip);
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('komputer')->with('pesan', 'Gagal memproses. Coba lagi sebentar lagi.');
        }

        // Sudah dalam keadaan itu (mis. dobel ketuk): tidak ada yang berubah.
        return redirect()->route('komputer')->with('pesan', $berhasil
            ? 'Komputer '.$komputer->komputer.' '.$hasil.'.'
            : 'Komputer '.$komputer->komputer.' sudah '.($arsip ? 'diarsipkan' : 'aktif').'.');
    }

    /** @return array<string, list<mixed>> */
    private function aturan(): array
    {
        $teks = ['nullable', 'string', 'max:200'];

        return [
            'komputer' => ['required', 'string', 'max:100'],
            'merek' => $teks,
            'model' => $teks,
            'tahun' => ['nullable', 'integer', 'between:1990,'.(now('Asia/Jakarta')->year + 1)],
            'pengguna' => $teks,
            'cpu' => $teks,
            'core' => ['nullable', 'integer', 'between:0,512'],
            'thread' => ['nullable', 'integer', 'between:0,1024'],
            'ram' => $teks,
            'storage' => $teks,
            'gpu' => $teks,
            'os' => $teks,
        ];
    }

    /** @return array<string, string> */
    private function pesan(): array
    {
        $pesan = [
            'serial.required' => 'Serial wajib diisi.',
            'serial.unique' => 'Serial sudah terdaftar.',
            'serial.max' => 'Serial paling panjang 100 huruf.',
            'komputer.required' => 'Computer Name wajib diisi.',
            'komputer.max' => 'Computer Name paling panjang 100 huruf.',
            'tahun.*' => 'Tahun harus angka yang masuk akal.',
            'core.*' => 'Core harus angka 0 atau lebih.',
            'thread.*' => 'Thread harus angka 0 atau lebih.',
        ];
        foreach (['merek', 'model', 'pengguna', 'cpu', 'ram', 'storage', 'gpu', 'os'] as $kolom) {
            $pesan[$kolom.'.max'] = 'Terlalu panjang (paling banyak 200 huruf).';
        }

        return $pesan;
    }
}

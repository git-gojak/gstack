<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Hardware Scanner (PRD F10). Menyimpan hasil pindai dari skrip lokal (log.ps1 / log.sh):
 * simpan komputer, satu baris scan_history (data lama, baru, daftar perubahan),
 * dan satu catatan maintenance Perawatan/Baik. Logika ini menggantikan fungsi
 * database lama `save_hardware_scan`.
 *
 * Perbaikan dari aplikasi lama (PRD bagian 9): status "Ada Perubahan" sungguh-sungguh
 * disimpan di sini, bukan hanya ditampilkan di layar seperti versi lama.
 */
class HardwareScanService
{
    /** Kolom yang dibandingkan untuk menentukan apakah ada perubahan spesifikasi. */
    private const BIDANG_BANDING = ['komputer', 'merek', 'model', 'cpu', 'core', 'thread', 'ram', 'storage', 'gpu', 'os', 'pengguna'];

    /** Label untuk ditampilkan di kolom "perubahan". */
    private const LABEL = [
        'komputer' => 'Nama Komputer', 'merek' => 'Merek', 'model' => 'Model', 'cpu' => 'CPU',
        'core' => 'Core', 'thread' => 'Thread', 'ram' => 'RAM', 'storage' => 'Storage',
        'gpu' => 'GPU', 'os' => 'Operating System', 'pengguna' => 'Pengguna',
    ];

    /** Cari komputer berdasarkan serial (tanpa peduli besar-kecil huruf atau spasi), termasuk yang arsip. */
    public function cariSerial(string $serial): ?object
    {
        $serial = trim($serial);
        if ($serial === '') {
            return null;
        }

        return DB::table('computers')->whereRaw('lower(trim(serial)) = ?', [mb_strtolower($serial)])->first();
    }

    /**
     * @param  array<string, mixed>  $isian  sudah divalidasi: scan_id, serial, komputer, merek, model,
     *                                        cpu, core, thread, ram, storage, gpu, os, pengguna, tahun, scan_terakhir
     * @return array{komputer: string, ada_perubahan: bool}
     */
    public function simpan(string $authId, array $isian): array
    {
        $scanId = trim((string) $isian['scan_id']);
        $serial = trim((string) $isian['serial']);

        return DB::transaction(function () use ($authId, $isian, $scanId, $serial) {
            // Dipakai trigger database untuk mencatat siapa pelakunya di log aktivitas.
            if (DB::connection()->getDriverName() === 'pgsql') {
                DB::select("select set_config('app.auth_user_id', ?, true)", [$authId]);
            }

            $admin = DB::table('users')->where('auth_user_id', $authId)->where('role', 'Admin')->where('is_active', true)->value('id');
            abort_if($admin === null, 403);

            if (DB::table('scan_history')->where('scan_id', $scanId)->exists()) {
                throw ValidationException::withMessages(['scan_id' => 'ID pemindaian ini sudah pernah disimpan. Silakan pindai ulang.']);
            }

            $existing = DB::table('computers')->whereRaw('lower(trim(serial)) = ?', [mb_strtolower($serial)])->lockForUpdate()->first();

            $scanAt = $this->waktuPindai($isian['scan_terakhir'] ?? null);
            $baru = $this->bidangBaru($isian);

            if ($existing) {
                $perubahanList = $this->daftarPerubahan($existing, $baru);
                $adaPerubahan = $perubahanList !== [];
                $statusLama = mb_strtolower(trim((string) $existing->status));

                $status = match (true) {
                    $statusLama === 'arsip' => 'Arsip',
                    $adaPerubahan => 'Ada Perubahan',
                    default => $existing->status ?: 'Aktif',
                };

                $perubahanTeks = $adaPerubahan
                    ? implode(', ', array_map(fn ($b) => self::LABEL[$b], $perubahanList))
                    : $existing->perubahan;

                DB::table('computers')->where('id', $existing->id)->update([
                    ...$baru,
                    'scan_terakhir' => $scanAt,
                    'perubahan' => $perubahanTeks,
                    'status' => $status,
                    'updated_by' => $admin,
                ]);

                $komputerId = $existing->id;
                $namaKomputer = $baru['komputer'] ?: (string) $existing->komputer;
                $dataSebelum = (array) $existing;
            } else {
                if (blank($isian['tahun'] ?? null) || blank($isian['pengguna'] ?? null)) {
                    throw ValidationException::withMessages(['pengguna' => 'Tahun perolehan dan pengguna wajib diisi untuk komputer baru.']);
                }

                $komputerId = (string) Str::uuid();
                $adaPerubahan = false;
                $namaKomputer = (string) $baru['komputer'];
                $dataSebelum = null;

                DB::table('computers')->insert([
                    'id' => $komputerId,
                    ...$baru,
                    'serial' => $serial,
                    'tahun' => (int) $isian['tahun'],
                    'scan_terakhir' => $scanAt,
                    'perubahan' => 'Komputer baru',
                    'status' => 'Aktif',
                    'created_by' => $admin,
                    'updated_by' => $admin,
                ]);
            }

            DB::table('scan_history')->insert([
                'scan_id' => $scanId,
                'computer_id' => $komputerId,
                'serial' => $serial,
                'scanned_at' => $scanAt,
                'scanned_by' => $admin,
                'previous_data' => $dataSebelum !== null ? json_encode($dataSebelum) : null,
                'scanned_data' => json_encode($baru + ['serial' => $serial]),
                'changes' => json_encode(array_map(fn ($b) => [
                    'field' => $b,
                    'before' => $dataSebelum[$b] ?? null,
                    'after' => $baru[$b] ?? null,
                ], $existing ? $this->daftarPerubahan($existing, $baru) : [])),
            ]);

            DB::table('maintenance')->insert([
                'legacy_id' => $scanId,
                'tanggal' => $scanAt->setTimezone('Asia/Jakarta')->toDateString(),
                'jenis_aset' => 'komputer',
                'nama_aset' => $namaKomputer,
                'serial' => $serial,
                'computer_id' => $komputerId,
                'kegiatan' => 'Perawatan',
                'kondisi' => 'Baik',
                'keterangan' => 'Pemindaian dan pemeriksaan spesifikasi komputer (Hardware Scanner)',
                'teknisi' => 'Teknisi',
                'created_by' => $admin,
            ]);

            return ['komputer' => $namaKomputer, 'ada_perubahan' => $adaPerubahan];
        });
    }

    /** @return array<string, mixed> */
    private function bidangBaru(array $isian): array
    {
        $kosong = fn ($k) => blank($isian[$k] ?? null) ? null : $isian[$k];
        $angka = fn ($k) => blank($isian[$k] ?? null) ? null : (int) $isian[$k];

        return [
            'komputer' => $kosong('komputer'),
            'merek' => $kosong('merek'),
            'model' => $kosong('model'),
            'cpu' => $kosong('cpu'),
            'core' => $angka('core'),
            'thread' => $angka('thread'),
            'ram' => $kosong('ram'),
            'storage' => $kosong('storage'),
            'gpu' => $kosong('gpu'),
            'os' => $kosong('os'),
            'pengguna' => $kosong('pengguna'),
        ];
    }

    /** @return list<string> nama bidang yang berubah */
    private function daftarPerubahan(object $lama, array $baru): array
    {
        $berubah = [];
        foreach (self::BIDANG_BANDING as $bidang) {
            $sebelum = $lama->{$bidang} ?? null;
            $sesudah = $baru[$bidang] ?? null;
            // Bandingkan sebagai teks supaya "4" dan 4 tidak dianggap beda.
            if ((string) ($sebelum ?? '') !== (string) ($sesudah ?? '')) {
                $berubah[] = $bidang;
            }
        }

        return $berubah;
    }

    private function waktuPindai(?string $teks): CarbonImmutable
    {
        $teks = trim((string) $teks);
        if ($teks === '') {
            return CarbonImmutable::now('Asia/Jakarta');
        }

        try {
            return CarbonImmutable::createFromFormat('Y-m-d H:i:s', $teks, 'Asia/Jakarta') ?: CarbonImmutable::now('Asia/Jakarta');
        } catch (\Throwable) {
            return CarbonImmutable::now('Asia/Jakarta');
        }
    }
}

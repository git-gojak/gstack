<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Menambah catatan maintenance. Hanya INSERT: riwayat tidak pernah diubah atau dihapus.
 */
class CatatMaintenanceService
{
    public const KEGIATAN = ['Perawatan', 'Perbaikan'];

    public const KERUSAKAN = ['Hardware', 'Software'];

    public const KONDISI = ['Baik', 'Perlu Perhatian', 'Rusak'];

    public const REFILL = ['T' => 'Tidak', 'Y' => 'Ya'];

    public const PENANGANAN = ['Teknisi', 'Vendor'];

    /** Jenis perangkat => [tabel, kolom nama, kolom id di maintenance, jarak jadwal dalam bulan]. */
    private const JENIS = [
        'komputer' => ['computers', 'komputer', 'computer_id', 6],
        'printer' => ['printers', 'unit', 'printer_id', 3],
    ];

    /** @return list<array{kunci: string, jenis: string, nama: string, rincian: string, serial: string}> */
    public function perangkat(): array
    {
        $daftar = [];
        foreach (self::JENIS as $jenis => [$tabel, $kolomNama]) {
            foreach ($this->aktif($tabel)->orderBy($kolomNama)->orderBy('serial')->get() as $p) {
                $daftar[] = [
                    'kunci' => $jenis.':'.$p->id,
                    'jenis' => ucfirst($jenis),
                    'nama' => (string) $p->{$kolomNama},
                    'rincian' => trim($jenis === 'komputer' ? (string) $p->pengguna : $p->merek.' '.$p->model),
                    'serial' => (string) $p->serial,
                ];
            }
        }

        return $daftar;
    }

    public function jadwal(string $jenis, string $kegiatan, string $tanggal): ?string
    {
        if ($kegiatan !== 'Perawatan') {
            return null;
        }

        return CarbonImmutable::createFromFormat('!Y-m-d', $tanggal)
            ->addMonthsNoOverflow(self::JENIS[$jenis][3])
            ->toDateString();
    }

    /**
     * @param  array<string, string|null>  $isian  sudah divalidasi
     * @return array{nama: string, jadwal: string|null}
     */
    public function simpan(string $authId, array $isian): array
    {
        [$jenis, $id] = explode(':', $isian['perangkat'], 2);
        [$tabel, $kolomNama, $kolomId] = self::JENIS[$jenis];

        return DB::transaction(function () use ($authId, $isian, $jenis, $id, $tabel, $kolomNama, $kolomId) {
            // Dipakai trigger database untuk mencatat siapa pelakunya di log aktivitas.
            if (DB::connection()->getDriverName() === 'pgsql') {
                DB::select("select set_config('app.auth_user_id', ?, true)", [$authId]);
            }

            $pencatat = DB::table('users')->where('auth_user_id', $authId)->where('role', 'Admin')->where('is_active', true)->value('id');
            abort_if($pencatat === null, 403);

            $perangkat = $this->aktif($tabel)->where('id', $id)->first();
            if (! $perangkat) {
                throw ValidationException::withMessages(['perangkat' => 'Perangkat tidak ditemukan atau sudah diarsipkan.']);
            }

            $jadwal = $this->jadwal($jenis, $isian['kegiatan'], $isian['tanggal']);
            $keterangan = $isian['kegiatan'] === 'Perbaikan'
                ? $isian['kerusakan'].' — '.$isian['keterangan']
                : $isian['keterangan'];

            DB::table('maintenance')->insert([
                'tanggal' => $isian['tanggal'],
                'jenis_aset' => $jenis,
                'nama_aset' => (string) $perangkat->{$kolomNama},
                'serial' => $perangkat->serial,
                $kolomId => $perangkat->id,
                'kegiatan' => $isian['kegiatan'],
                'kondisi' => $isian['kondisi'],
                'keterangan' => $keterangan,
                'refill' => $isian['refill'],
                'teknisi' => $isian['teknisi'],
                'jadwal' => $jadwal,
                'created_by' => $pencatat,
            ]);

            return ['nama' => (string) $perangkat->{$kolomNama}, 'jadwal' => $jadwal];
        });
    }

    private function aktif(string $tabel)
    {
        return DB::table($tabel)->whereRaw("lower(coalesce(status, '')) <> 'arsip'");
    }
}

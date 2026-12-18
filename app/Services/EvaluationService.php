<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Evaluasi perangkat (PRD F8): Layak, Perlu Diperhatikan, Perlu Diganti, beserta
 * alasan per parameter. Perangkat arsip tidak dievaluasi. Hanya membaca database.
 * Aturan lengkap ada di skill `glaravel-aturan-bisnis`; standar angka di config/glaravel.php.
 */
class EvaluationService
{
    public const LABEL = ['layak' => 'Layak', 'perhatikan' => 'Perlu Diperhatikan', 'ganti' => 'Perlu Diganti'];

    /** Urutan dari yang terbaik ke terburuk; seri memilih yang paling akhir (lebih buruk). */
    private const URUTAN = ['layak', 'perhatikan', 'ganti'];

    /** @return Collection<int, array{id: string, nama: string, serial: string, status: string, label: string, parameter: list<array{nama: string, nilai: string, status: string, label: string, alasan: string}>, catatan_khusus: string|null}> */
    public function komputer(bool $admin): Collection
    {
        $baris = DB::table('computers')
            ->whereRaw("lower(coalesce(status, '')) <> 'arsip'")
            ->select(['id', 'komputer', 'komputer_public', 'serial', 'serial_public', 'tahun', 'cpu', 'core', 'thread', 'ram', 'storage'])
            ->get();

        return $baris
            ->map(fn ($p) => [
                'id' => $p->id,
                'nama' => (($admin ? $p->komputer : $p->komputer_public) ?: '-'),
                'serial' => (($admin ? $p->serial : $p->serial_public) ?: '-'),
                ...$this->evaluasiKomputer($p),
            ])
            ->sortBy(fn ($baris) => mb_strtolower($baris['nama']))
            ->values();
    }

    /** @return Collection<int, array{id: string, nama: string, serial: string, status: string, label: string, parameter: list<array{nama: string, nilai: string, status: string, label: string, alasan: string}>, catatan_khusus: string|null}> */
    public function printer(bool $admin): Collection
    {
        $printer = DB::table('printers')
            ->whereRaw("lower(coalesce(status, '')) <> 'arsip'")
            ->select(['id', 'unit', 'serial', 'serial_public', 'ftp'])
            ->get();

        if ($printer->isEmpty()) {
            return collect();
        }

        $jumlahPerbaikan = $this->jumlahPerbaikanPerSerial();

        return $printer
            ->map(function ($p) use ($admin, $jumlahPerbaikan) {
                $kunci = mb_strtoupper(trim((string) $p->serial));
                $perbaikan = $kunci === '' ? null : (int) ($jumlahPerbaikan[$kunci] ?? 0);

                return [
                    'id' => $p->id,
                    'nama' => $p->unit ?: '-',
                    'serial' => (($admin ? $p->serial : $p->serial_public) ?: '-'),
                    ...$this->evaluasiPrinter($p, $perbaikan),
                ];
            })
            ->sortBy(fn ($baris) => mb_strtolower($baris['nama']))
            ->values();
    }

    private function evaluasiKomputer(object $row): array
    {
        $cfg = config('glaravel.evaluasi.komputer');
        $parameter = [];

        $usia = $this->usiaDariTahun($row->tahun);
        $pUsia = $usia === null
            ? ['status' => 'perhatikan', 'alasan' => 'Data usia tidak tersedia atau tidak valid.']
            : $this->pita((float) $usia, [
                ['maks' => $cfg['usia']['layak_maks'], 'status' => 'layak', 'alasan' => 'Usia perangkat masih dalam batas Layak.'],
                ['maks' => $cfg['usia']['perhatikan_maks'], 'status' => 'perhatikan', 'alasan' => 'Usia perangkat perlu diperhatikan.'],
                ['status' => 'ganti', 'alasan' => 'Usia perangkat melewati batas Perlu Diperhatikan.'],
            ]);
        $parameter[] = $this->param('Usia Perangkat', $usia === null ? 'Tidak diketahui' : "$usia tahun", $pUsia['status'], $pUsia['alasan']);

        $cpuTeks = $row->cpu;
        $kelasCpu = $this->kelasCpu($cpuTeks);
        $generasiIntel = $this->generasiIntel($cpuTeks);
        $kelasMap = [3 => 'ganti', 5 => 'layak', 7 => 'layak', 9 => 'layak'];
        $statusKelas = $kelasCpu === null ? 'perhatikan' : ($kelasMap[$kelasCpu] ?? 'perhatikan');

        $coreAngka = blank($row->core) ? null : (float) $row->core;
        $pCore = $coreAngka === null
            ? ['status' => 'perhatikan']
            : $this->pita($coreAngka, [
                ['maks' => $cfg['core']['ganti_maks'], 'status' => 'ganti'],
                ['maks' => $cfg['core']['perhatikan_maks'], 'status' => 'perhatikan'],
                ['status' => 'layak'],
            ]);

        $threadAngka = blank($row->thread) ? null : (float) $row->thread;
        $pThread = $threadAngka === null
            ? ['status' => 'perhatikan']
            : $this->pita($threadAngka, [
                ['maks' => $cfg['thread']['ganti_maks'], 'status' => 'ganti'],
                ['maks' => $cfg['thread']['perhatikan_maks'], 'status' => 'perhatikan'],
                ['status' => 'layak'],
            ]);

        if ($generasiIntel !== null) {
            $pProsesor = $this->pita((float) $generasiIntel, [
                ['maks' => $cfg['prosesor_intel_generasi']['ganti_maks'], 'status' => 'ganti', 'alasan' => 'Prosesor Intel generasi 1 sampai 5 masuk kategori Perlu Diganti.'],
                ['maks' => $cfg['prosesor_intel_generasi']['perhatikan_maks'], 'status' => 'perhatikan', 'alasan' => 'Prosesor Intel generasi 6 sampai 7 masuk kategori Perlu Diperhatikan.'],
                ['status' => 'layak', 'alasan' => 'Prosesor Intel generasi 8 ke atas masuk kategori Layak.'],
            ]);
            $parameter[] = $this->param('Prosesor', ($cpuTeks ?: '-')." (Generasi $generasiIntel)", $pProsesor['status'], $pProsesor['alasan']);
        } else {
            $statusProsesor = $this->gabungan([$statusKelas, $pCore['status'], $pThread['status']]);
            $nilaiProsesor = ($cpuTeks ?: 'CPU tidak tercatat').' · Core: '.(blank($row->core) ? 'Tidak tercatat' : $row->core).' · Thread: '.(blank($row->thread) ? 'Tidak tercatat' : $row->thread);
            $parameter[] = $this->param('Prosesor', $nilaiProsesor, $statusProsesor, 'Penilaian prosesor AMD atau prosesor non-Intel menggunakan gabungan aturan kelas CPU, Core, dan Thread.');
        }

        $ramTeks = $row->ram;
        $ram = $this->ram($ramTeks);
        $tipeDikenal = ['DDR3', 'DDR4', 'DDR5'];

        if ($ram['kapasitas'] !== null && $ram['kapasitas'] < $cfg['ram_minimum_gb']) {
            $pRam = ['status' => 'ganti', 'alasan' => 'Kapasitas RAM berada di bawah batas minimum.'];
        } elseif (blank($ramTeks) || ($ram['tipe'] === null && $ram['kapasitas'] === null)) {
            $pRam = ['status' => 'perhatikan', 'alasan' => 'Data RAM tidak tersedia atau tidak valid.'];
        } elseif ($ram['tipe'] === null || ! in_array($ram['tipe'], $tipeDikenal, true)) {
            $pRam = ['status' => 'perhatikan', 'alasan' => 'Jenis RAM belum dapat dikenali.'];
        } elseif ($ram['tipe'] === 'DDR3') {
            $pRam = ['status' => 'ganti', 'alasan' => 'RAM menggunakan DDR3.'];
        } elseif ($ram['kapasitas'] === null) {
            $pRam = ['status' => 'perhatikan', 'alasan' => 'Data RAM tidak tersedia atau tidak valid.'];
        } else {
            $batas = $ram['tipe'] === 'DDR4' ? $cfg['ram_ddr4_perhatikan_maks_gb'] : $cfg['ram_ddr5_perhatikan_maks_gb'];
            $pRam = $ram['kapasitas'] <= $batas
                ? ['status' => 'perhatikan', 'alasan' => "Kapasitas RAM {$ram['tipe']} perlu diperhatikan."]
                : ['status' => 'layak', 'alasan' => "Kapasitas RAM {$ram['tipe']} memenuhi standar Layak."];
        }
        $parameter[] = $this->param('RAM', $ramTeks ?: 'Tidak tercatat', $pRam['status'], $pRam['alasan']);

        $storageTeks = mb_strtolower((string) $row->storage);
        $pStorage = match (true) {
            str_contains($storageTeks, 'nvme') => ['status' => 'layak', 'alasan' => 'Perangkat menggunakan NVMe.'],
            str_contains($storageTeks, 'ssd') => ['status' => 'perhatikan', 'alasan' => 'Perangkat menggunakan SSD.'],
            str_contains($storageTeks, 'hdd') => ['status' => 'ganti', 'alasan' => 'Storage yang tercatat hanya HDD.'],
            default => ['status' => 'perhatikan', 'alasan' => 'Jenis storage belum tercatat atau belum dikenali.'],
        };
        $parameter[] = $this->param('Storage', $row->storage ?: 'Tidak tercatat', $pStorage['status'], $pStorage['alasan']);

        $status = $this->gabungan(array_column($parameter, 'status'));
        $catatanKhusus = null;

        $platformIntelLama = $generasiIntel !== null && $generasiIntel >= 1 && $generasiIntel <= 5;
        $khusus = $cfg['aturan_khusus'];
        $cocokKhusus = $generasiIntel === null
            && $usia !== null && $usia >= $khusus['usia_min']
            && $kelasCpu === $khusus['kelas_cpu']
            && $coreAngka !== null && $coreAngka <= $khusus['core_maks']
            && $ram['tipe'] === $khusus['jenis_ram'];

        if ($platformIntelLama) {
            $status = 'ganti';
            $catatanKhusus = "Prosesor Intel generasi $generasiIntel termasuk platform lama dan tidak layak di-upgrade hanya dengan mengganti CPU.";
        } elseif ($cocokKhusus) {
            $status = 'ganti';
            $catatanKhusus = 'Platform perangkat tidak layak di-upgrade berdasarkan kombinasi usia, kelas prosesor, core, dan jenis RAM.';
        }

        return ['status' => $status, 'label' => self::LABEL[$status], 'parameter' => $parameter, 'catatan_khusus' => $catatanKhusus];
    }

    private function evaluasiPrinter(object $row, ?int $jumlahPerbaikan): array
    {
        $cfg = config('glaravel.evaluasi.printer');
        $parameter = [];

        $usia = $this->usiaDariTanggal($row->ftp);
        $pUsia = $usia === null
            ? ['status' => 'perhatikan', 'alasan' => 'Tanggal FTP tidak tersedia atau tidak valid.']
            : $this->pita((float) $usia, [
                ['maks' => $cfg['usia']['layak_maks'], 'status' => 'layak', 'alasan' => 'Usia printer masih dalam batas Layak.'],
                ['maks' => $cfg['usia']['perhatikan_maks'], 'status' => 'perhatikan', 'alasan' => 'Usia printer perlu diperhatikan.'],
                ['status' => 'ganti', 'alasan' => 'Usia printer melewati batas Perlu Diperhatikan.'],
            ]);
        $parameter[] = $this->param('Usia Printer', $usia === null ? 'Tidak diketahui' : "$usia tahun", $pUsia['status'], $pUsia['alasan']);

        $pPerbaikan = $jumlahPerbaikan === null
            ? ['status' => 'perhatikan', 'alasan' => 'Riwayat perbaikan belum dapat dihitung.']
            : $this->pita((float) $jumlahPerbaikan, [
                ['maks' => $cfg['perbaikan']['layak_maks'], 'status' => 'layak', 'alasan' => 'Jumlah perbaikan masih dalam batas Layak.'],
                ['maks' => $cfg['perbaikan']['perhatikan_maks'], 'status' => 'perhatikan', 'alasan' => 'Jumlah perbaikan perlu diperhatikan.'],
                ['status' => 'ganti', 'alasan' => 'Jumlah perbaikan melewati batas Perlu Diperhatikan.'],
            ]);
        $parameter[] = $this->param('Riwayat Perbaikan', $jumlahPerbaikan === null ? 'Tidak diketahui' : "$jumlahPerbaikan kali", $pPerbaikan['status'], $pPerbaikan['alasan']);

        $status = $this->gabungan(array_column($parameter, 'status'));

        return ['status' => $status, 'label' => self::LABEL[$status], 'parameter' => $parameter, 'catatan_khusus' => null];
    }

    /** @return array<string, int> kunci = serial (huruf besar, tanpa spasi tepi) */
    private function jumlahPerbaikanPerSerial(): array
    {
        return DB::table('maintenance')
            ->whereRaw("lower(coalesce(jenis_aset, '')) in ('printer', 'printers')")
            ->whereRaw("lower(coalesce(kegiatan, '')) = 'perbaikan'")
            ->whereRaw("coalesce(trim(serial), '') <> ''")
            ->selectRaw('upper(trim(serial)) as kunci, count(*) as jumlah')
            ->groupBy(DB::raw('upper(trim(serial))'))
            ->pluck('jumlah', 'kunci')
            ->all();
    }

    private function usiaDariTahun(mixed $nilai): ?int
    {
        $teks = trim((string) ($nilai ?? ''));
        if ($teks === '' || ! is_numeric($teks) || (float) $teks !== floor((float) $teks)) {
            return null;
        }

        $tahun = (int) $teks;
        $sekarang = (int) CarbonImmutable::now('Asia/Jakarta')->format('Y');
        if ($tahun < 1900 || $tahun > $sekarang) {
            return null;
        }

        return $sekarang - $tahun;
    }

    private function usiaDariTanggal(mixed $nilai): ?int
    {
        $teks = trim((string) ($nilai ?? ''));
        if ($teks === '') {
            return null;
        }

        try {
            $tanggal = CarbonImmutable::parse($teks, 'Asia/Jakarta')->startOfDay();
        } catch (\Throwable) {
            return null;
        }

        $hariIni = CarbonImmutable::now('Asia/Jakarta')->startOfDay();
        if ($tanggal->greaterThan($hariIni)) {
            return null;
        }

        return max(0, (int) $tanggal->diffInYears($hariIni));
    }

    private function kelasCpu(mixed $teks): ?int
    {
        $t = mb_strtoupper((string) $teks);
        if (preg_match('/\bCORE\s*I([3579])\b|\bI([3579])[-\s]?\d{4,5}\b/', $t, $m)) {
            return (int) ($m[1] !== '' ? $m[1] : $m[2]);
        }
        if (preg_match('/\bRYZEN\s*([3579])\b/', $t, $m)) {
            return (int) $m[1];
        }

        return null;
    }

    private function generasiIntel(mixed $teks): ?int
    {
        $t = mb_strtoupper((string) $teks);
        if (! preg_match('/\bI[3579][-\s]?(\d{4,5})(?:G\d)?\b/', $t, $m)) {
            return null;
        }

        $model = $m[1];
        $duaAwal = (int) substr($model, 0, 2);
        if (strlen($model) === 5 || ($duaAwal >= 10 && $duaAwal <= 19)) {
            return $duaAwal;
        }

        return (int) substr($model, 0, 1);
    }

    /** @return array{tipe: string|null, kapasitas: float|null} */
    private function ram(mixed $teks): array
    {
        $t = mb_strtoupper((string) $teks);
        $tipe = preg_match('/\bDDR\s*([345])\b/', $t, $m) ? 'DDR'.$m[1] : null;
        $kapasitas = preg_match('/(\d+(?:[.,]\d+)?)\s*GB\b/', $t, $m) ? (float) str_replace(',', '.', $m[1]) : null;

        return ['tipe' => $tipe, 'kapasitas' => $kapasitas];
    }

    /** @param  list<array{maks?: float|int, status: string, alasan?: string}>  $pita */
    private function pita(float $nilai, array $pita): array
    {
        foreach ($pita as $aturan) {
            if (! isset($aturan['maks']) || $nilai <= $aturan['maks']) {
                return $aturan;
            }
        }

        return end($pita);
    }

    /** @param  list<string>  $statusList */
    private function gabungan(array $statusList): string
    {
        $total = array_fill_keys(self::URUTAN, 0);
        foreach ($statusList as $s) {
            if (isset($total[$s])) {
                $total[$s]++;
            }
        }

        $maks = max($total);
        $terikat = array_values(array_filter(self::URUTAN, fn ($k) => $total[$k] === $maks));

        return end($terikat);
    }

    private function param(string $nama, string $nilai, string $status, string $alasan): array
    {
        return ['nama' => $nama, 'nilai' => $nilai, 'status' => $status, 'label' => self::LABEL[$status], 'alasan' => $alasan];
    }
}

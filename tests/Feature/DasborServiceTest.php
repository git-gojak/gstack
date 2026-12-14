<?php

namespace Tests\Feature;

use App\Services\DasborService;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class DasborServiceTest extends TestCase
{
    public function test_menghitung_angka_dasbor(): void
    {
        $data = (new DasborService)->hitung(
            collect([
                (object) ['id' => '1', 'tahun' => 2026, 'pengguna' => 'FIN-****'],
                (object) ['id' => '2', 'tahun' => 2020, 'pengguna' => '******'],
            ]),
            collect([(object) ['id' => '9', 'unit' => 'fin', 'ftp' => '2026-01-10']]),
            collect([
                $this->catatan(['computer_id' => '1', 'kondisi' => 'Baik', 'jadwal' => '2026-12-07']),
                $this->catatan(['computer_id' => '1', 'kondisi' => 'Rusak', 'jadwal' => '2026-01-01']),
                $this->catatan(['printer_id' => '9', 'kegiatan' => 'Perbaikan', 'kondisi' => 'Perlu Perhatian', 'jadwal' => null]),
            ]),
            1,
            0,
            CarbonImmutable::parse('2026-12-13', 'Asia/Jakarta'),
        );

        $this->assertSame([2, 1, 3, 1], array_column($data['ringkasan'], 'nilai'));
        $this->assertSame([['nama' => 'FIN', 'komputer' => 1, 'printer' => 1]], $data['unit']);
        $this->assertSame([1, 0, 0], array_column($data['ringkasanJadwal'], 'nilai'));
        $this->assertSame('Komputer · Terlambat 6 hari', $data['jadwal'][0]['keterangan']);
        $this->assertSame([1, 0, 1, 1], array_column($data['kondisi'], 'komputer'));
        $this->assertSame([0, 1, 0, 0], array_column($data['kondisi'], 'printer'));
    }

    public function test_database_gagal_menampilkan_pesan(): void
    {
        config(['glaravel.sumber_data' => 'database']);

        $this->get('/')->assertOk()->assertSee('Data gagal dimuat');
    }

    private function catatan(array $isi): object
    {
        return (object) [
            'computer_id' => null,
            'printer_id' => null,
            'tanggal' => '2026-12-01',
            'nama_aset' => 'PC',
            'kegiatan' => 'Perawatan',
            'keterangan' => 'Cek',
            ...$isi,
        ];
    }
}

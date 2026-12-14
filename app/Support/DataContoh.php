<?php

namespace App\Support;

/**
 * Data dummy untuk dasbor, sama dengan gambar di docs/desain.
 * Diganti dengan data asli setelah database GLaravel dibuat.
 */
class DataContoh
{
    public static function dasbor(): array
    {
        return [
            'tanggal' => 'Minggu, 13 Desember 2026',
            'ringkasan' => [
                ['label' => 'Komputer', 'judul' => 'Total Komputer', 'ikon' => 'device-desktop', 'warna' => 'text-ink', 'nilai' => 48, 'rincian' => '6 baru tahun ini · 3 arsip'],
                ['label' => 'Printer', 'judul' => 'Total Printer', 'ikon' => 'printer', 'warna' => 'text-ink', 'nilai' => 21, 'rincian' => '2 baru tahun ini · 1 arsip'],
                ['label' => 'Maintenance', 'judul' => 'Riwayat Maintenance', 'ikon' => 'tool', 'warna' => 'text-warn', 'nilai' => 134, 'rincian' => '97 perawatan · 37 perbaikan'],
                ['label' => 'Kondisi baik', 'judul' => 'Kondisi Baik', 'ikon' => 'circle-check', 'warna' => 'text-ok', 'nilai' => 54, 'rincian' => 'dari 69 perangkat aktif'],
            ],
            'unit' => [
                ['nama' => 'FIN', 'komputer' => 12, 'printer' => 5],
                ['nama' => 'HRD', 'komputer' => 8, 'printer' => 3],
                ['nama' => 'OPS', 'komputer' => 16, 'printer' => 8],
                ['nama' => 'IT', 'komputer' => 7, 'printer' => 2],
                ['nama' => 'MKT', 'komputer' => 5, 'printer' => 3],
            ],
            'ringkasanJadwal' => [
                ['label' => 'Terlambat', 'nilai' => 4, 'warna' => 'text-bad'],
                ['label' => '≤ 30 hari', 'nilai' => 9, 'warna' => 'text-warn'],
                ['label' => 'Terjadwal', 'nilai' => 41, 'warna' => 'text-ink'],
            ],
            'jadwal' => [
                ['nama' => 'FIN-PC-03', 'keterangan' => 'Komputer · Terlambat 6 hari', 'warna' => 'text-bad', 'tanggal' => '7 Des'],
                ['nama' => 'Printer HRD', 'keterangan' => 'Printer · 2 hari lagi', 'warna' => 'text-warn', 'tanggal' => '15 Des'],
                ['nama' => 'OPS-PC-11', 'keterangan' => 'Komputer · 9 hari lagi', 'warna' => 'text-warn', 'tanggal' => '22 Des'],
                ['nama' => 'Printer OPS', 'keterangan' => 'Printer · 41 hari lagi', 'warna' => 'text-muted', 'tanggal' => '23 Jan'],
            ],
            'aktivitas' => [
                ['nama' => 'IT-PC-02', 'keterangan' => 'Perawatan · Pembersihan dan cek suhu', 'kondisi' => 'Baik', 'warna' => 'text-ok', 'tanggal' => '12 Des'],
                ['nama' => 'Printer FIN', 'keterangan' => 'Perbaikan · Hardware, roller macet', 'kondisi' => 'Perlu Perhatian', 'warna' => 'text-warn', 'tanggal' => '11 Des'],
                ['nama' => 'OPS-PC-07', 'keterangan' => 'Perbaikan · Software, instal ulang', 'kondisi' => 'Baik', 'warna' => 'text-ok', 'tanggal' => '10 Des'],
                ['nama' => 'Printer MKT', 'keterangan' => 'Perawatan · Isi ulang tinta', 'kondisi' => 'Baik', 'warna' => 'text-ok', 'tanggal' => '9 Des'],
            ],
            'kondisi' => [
                ['nama' => 'Baik', 'titik' => 'bg-ok', 'komputer' => 38, 'printer' => 16],
                ['nama' => 'Perlu Perhatian', 'titik' => 'bg-warn', 'komputer' => 5, 'printer' => 2],
                ['nama' => 'Rusak (termasuk arsip)', 'titik' => 'bg-bad', 'komputer' => 4, 'printer' => 1],
                ['nama' => 'Belum Ada Data', 'titik' => 'bg-muted', 'komputer' => 4, 'printer' => 3],
            ],
        ];
    }
}

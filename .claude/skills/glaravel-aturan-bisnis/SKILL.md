---
name: glaravel-aturan-bisnis
description: Gunakan saat menulis atau memeriksa logika GLaravel untuk evaluasi perangkat, jadwal maintenance, masa pakai printer, pengajuan tinta, penyamaran data, dan angka dashboard.
---

# Aturan bisnis (dari aplikasi asli)

Semua angka standar disimpan di `config/glaravel.php`. Setiap aturan punya unit test.
Sumber: `js/eval-standard.js`, `js/eval.js`, `js/ink.js`, `js/dashboard.js`.

## Status evaluasi
`Layak`, `Perlu Diperhatikan`, `Perlu Diganti`. Setiap parameter berbobot 1; status dengan total terbesar menang; **seri → pilih yang lebih buruk**. Perangkat arsip tidak dievaluasi.

## Komputer: 4 parameter (usia, prosesor, RAM, storage)

**Usia** = tahun sekarang − `tahun`: ≤ 8 Layak · 9–12 Perhatikan · > 12 Ganti · kosong/tidak valid Perhatikan.

**Prosesor Intel** (regex `\bI[3579][-\s]?(\d{4,5})(?:G\d)?\b`; generasi = 2 digit awal jika model 5 digit atau 2 digit awalnya 10–19, selain itu 1 digit awal):
generasi ≤ 5 Ganti · 6–7 Perhatikan · ≥ 8 Layak.
**Intel generasi 1–5 membuat hasil akhir langsung Perlu Diganti.**

**Prosesor lain (AMD dll.)**: gabungan 3 nilai (seri → terburuk):
- Kelas (Core iN / Ryzen N): 3 Ganti · 5, 7, 9 Layak · tidak dikenali Perhatikan
- Core: ≤ 1 Ganti · 2–3 Perhatikan · ≥ 4 Layak · kosong Perhatikan
- Thread: ≤ 4 Ganti · 5–11 Perhatikan · ≥ 12 Layak · kosong Perhatikan

**RAM** (ambil `DDR3/4/5` dan angka `GB` dari teks), periksa berurutan:
1. < 4 GB → Ganti
2. Kosong / tidak ada jenis dan kapasitas → Perhatikan
3. Jenis tidak dikenali → Perhatikan
4. DDR3 → Ganti
5. DDR4: ≤ 8 GB Perhatikan, > 8 Layak
6. DDR5: ≤ 7 GB Perhatikan, > 7 Layak
7. Kapasitas tidak terbaca (jenis DDR4/5) → Perhatikan

**Storage** (cocokkan berurutan, tanpa beda huruf besar): `nvme` Layak · `ssd` Perhatikan · `hdd` Ganti · lainnya Perhatikan.

**Aturan khusus non-Intel** → Perlu Diganti bila semua: usia ≥ 9, kelas 3, core ≤ 2, DDR3.

## Printer: 2 parameter
- Usia penuh dari `ftp`: ≤ 5 Layak · 6–8 Perhatikan · > 8 Ganti · kosong/masa depan Perhatikan.
- Jumlah maintenance `Perbaikan` dengan serial sama: ≤ 1 Layak · 2–3 Perhatikan · > 3 Ganti · tidak bisa dihitung Perhatikan.

## Jadwal maintenance
- `Perawatan`: komputer +6 bulan, printer +3 bulan (`addMonthsNoOverflow`).
- `Perbaikan`: jadwal kosong. Keterangan disimpan sebagai `Hardware — ...` atau `Software — ...`.
- Dashboard memakai **Perawatan terbaru** per perangkat: Terlambat (< hari ini), Segera (hari ini s.d. +30), Terjadwal (> +30).

## Masa pakai printer
Selisih `ftp` sampai hari ini (Asia/Jakarta) dalam tahun, bulan, hari.

## Kondisi perangkat
Kondisi dari catatan maintenance terbaru per perangkat aktif; tanpa catatan = Belum Ada Data. Jumlah arsip ditambahkan ke "Rusak".

## Unit
Printer: kolom `unit`; komputer: awalan `pengguna` sebelum `-`. Ambil bagian sebelum `-`, huruf besar.

## Pengajuan tinta (hanya Admin)
- Printer arsip tidak dihitung.
- Tipe tinta: tepat satu dari `001`, `003`, `664` di teks `tinta`. Unit kosong atau tipe tidak dikenali → daftar "tidak terhitung" beserta alasannya.
- Per printer: BK 2, C 1, M 1, Y 1 botol.

| Tipe | BK | C / M / Y |
|---|---|---|
| 001 | 225.000 | 110.000 |
| 003 | 110.000 | 110.000 |
| 664 | 100.000 | 100.000 |

- Baris = kelompok unit + tipe, urut unit lalu tipe.
- Bagi ke 4 tahap, botol demi botol, urutan warna BK, C, M, Y lalu urutan baris: pilih tahap dengan jumlah botol (tipe + warna itu) paling sedikit; jika sama, pilih tahap dengan total biaya terkecil; jika masih sama, tahap paling awal.

## Penyamaran (publik)
- Serial: bintang kecuali 4 terakhir; panjang ≤ 4 semua bintang.
- Nama komputer: 2 awal + bintang + 2 akhir; ≤ 4 semua bintang.
- Pengguna: pertahankan sampai tanda `-` pertama, sisanya bintang; tanpa `-` semua bintang.
- Berlaku juga pada `nama_aset` maintenance komputer; nama aset printer tidak disamarkan.
- Pencarian publik tidak boleh mencocokkan nilai asli.

# PRD — GLaravel

Versi 1.0 · 13 Desember 2026 · Status: draf untuk disetujui pemilik

Acuan: repo `git-gojak/gojak` (commit `472a759`, 8 Des 2026) dan struktur database Neon project `gojak` (hanya struktur, tanpa isi data).

## 1. Ringkasan

GLaravel adalah penulisan ulang **GoJak TechOps** (aplikasi inventaris dan maintenance komputer serta printer) dari JavaScript ke **Laravel + PHP + Tailwind CSS + Tabler Icons**, dengan tema **dark & light**.

## 2. Tujuan dan batasan

**Tujuan**
- Semua fitur yang dipakai sekarang tersedia kembali dengan perilaku yang sama.
- Aturan bisnis pindah ke PHP, satu tempat, dan punya tes.
- Nyaman dipakai di HP maupun desktop, dalam tema dark dan light.
- Stiker QR yang sudah tercetak tetap bisa dipindai (isi QR = serial).

**Bukan tujuan (versi 1)**
- Fitur baru di luar aplikasi asli (selain tema light).
- Undangan / kirim ulang akses Admin (di aplikasi asli belum aktif).
- Mode offline penuh.

**Batasan**
- Repo dan database asli **tidak diubah**. Keduanya sedang dipakai.
- GLaravel memakai repo baru dan database baru.
- "PHP" bukan berarti tanpa JavaScript sama sekali: kamera QR, tombol tema, dan komunikasi ke scanner lokal tetap butuh sedikit JS di browser.

## 3. Pengguna

| Peran | Login | Akses |
|---|---|---|
| Publik | Tidak | Melihat dashboard, daftar komputer/printer, maintenance, evaluasi, panduan, QR Info. Data sensitif disamarkan. |
| Admin | Email + password | Semua akses, data penuh, tambah/ubah/arsip, catat maintenance, cetak QR, pengajuan tinta, hardware scanner. |

## 4. Teknologi

| Bagian | Sekarang | GLaravel |
|---|---|---|
| Bahasa | JavaScript | PHP 8.3+ |
| Framework | Tanpa framework + Cloudflare Pages Functions | Laravel 13 |
| Tampilan | 8 file CSS | Blade + Tailwind CSS v4 (Vite) |
| Interaksi | JS manual | Alpine.js secukupnya |
| Ikon | Sprite SVG sendiri | Tabler Icons (`secondnetwork/blade-tabler-icons`) |
| Database | Neon PostgreSQL | Neon PostgreSQL, **project baru** |
| Login | Neon Auth (JWT) | Neon Auth (akun yang sudah ada), sesi Laravel di cookie |
| PDF | jsPDF / print browser | `barryvdh/laravel-dompdf` |
| Buat QR | qr-code-styling | `endroid/qr-code` |
| Pindai QR | html5-qrcode (CDN) | html5-qrcode (dibundel Vite) |
| Hosting | Cloudflare Pages | Vercel (container, `Dockerfile` + FrankenPHP) |

Catatan hosting: filesystem container tidak permanen, jadi session dan cache disimpan di database, dan file PDF dibuat langsung saat diunduh. Migrasi database dijalankan sebagai langkah rilis terpisah.

## 5. Kebutuhan fungsional

### F1. Autentikasi (Tahap 1)
- Login, logout, "ingat saya".
- Ganti password (minimal 8 karakter) dan reset lewat email.
- Hanya akun `role = Admin` dan `is_active = true`.
- Pembatasan percobaan login (throttle).

Keputusan pemilik: memakai Neon Auth project `gojak-next`, bukan auth bawaan Laravel, agar akun yang sudah ada bisa langsung dipakai. Password disimpan dan email reset dikirim oleh Neon; GLaravel hanya membaca `public.users` untuk memastikan role dan status aktif. "Ingat saya" berlaku 7 hari.

Kriteria terima: akun nonaktif tidak bisa masuk; semua route tulis menolak pengunjung tanpa login.

### F2. Dashboard (Tahap 1)
- Kartu: total komputer, total printer, riwayat maintenance, perolehan tahun ini, jumlah arsip, jumlah perawatan dan perbaikan.
- Monitoring perangkat per unit.
- Jadwal perawatan: Terlambat, Segera (≤ 30 hari), Terjadwal; 5 per halaman.
- Aktivitas terbaru: maksimal 25, 5 per halaman.
- Tabel kondisi perangkat: Baik, Perlu Perhatian, Rusak, Belum Ada Data.

### F3. Inventaris komputer (Tahap 1)
- Kolom: Computer Name, Manufacturer, Model, Serial, Pengguna, Tahun.
- Detail: CPU, Core, Thread, RAM, Storage, GPU, OS, waktu scan, perubahan, status.
- Cari, urutkan, paginasi (10/20/50/semua).
- Admin: tambah, ubah (serial tidak bisa diubah dari form), arsip, aktifkan lagi.
- Wajib: Computer Name dan Serial. Serial unik.

### F4. Inventaris printer (Tahap 1)
- Kolom: Serial, Unit, Merek, Model, Jenis Tinta, Tanggal FTP, Masa Pakai.
- Masa Pakai dihitung otomatis dari FTP.
- Cari, urutkan, paginasi, tambah, ubah, arsip.

### F5. Maintenance (Tahap 1)
- Tabel riwayat dengan cari, urut, paginasi.
- Form (Admin): tanggal, jenis kegiatan (Perawatan/Perbaikan), jenis kerusakan (Hardware/Software, wajib untuk Perbaikan), keterangan, kondisi, refill, penanganan (Teknisi/Vendor).
- Jadwal berikutnya otomatis: komputer 6 bulan, printer 3 bulan, Perbaikan tanpa jadwal.
- Riwayat **tidak bisa diubah atau dihapus**.

### F6. Tema dark & light (Tahap 1)
- Tombol ganti tema di header: Terang dan Gelap (sesuai `docs/desain`). Sebelum dipilih, mengikuti tema perangkat.
- Pilihan diingat per browser; tidak ada kedipan tema saat halaman dimuat.
- Palet **Netral** (abu hangat, aksen hitam di Terang dan putih gading di Gelap). Warna hijau, kuning, merah hanya untuk status.
- Ikon Tabler gaya **garis** (outline).
- Kontras teks minimal WCAG AA di kedua tema. Nilai warna ada di skill `glaravel-ui`.
- PDF dan stiker selalu berlatar putih.

### F7. QR (Tahap 2)
- Admin memilih perangkat lalu mengunduh PDF stiker A4: 10 kolom × 11 baris, stiker 18,8 × 25,5 mm, berisi QR, serial, dan nama/unit.
- Pindai dengan kamera: publik melihat detail tersamar + riwayat; Admin mengonfirmasi perangkat lalu mencatat maintenance, kemudian kamera terbuka lagi.

### F8. Evaluasi perangkat (Tahap 2)
- Hasil: Layak, Perlu Diperhatikan, Perlu Diganti, beserta alasan per parameter; 5 per halaman.
- Aturan lengkap ada di skill `glaravel-aturan-bisnis`.

### F9. Pengajuan tinta (Tahap 2)
- Admin membuat laporan PDF A4: rincian per unit, rekap per tipe, rencana pembelian 4 tahap, daftar printer tidak terhitung.
- Harga tinta disimpan di `config/`, bukan di dalam kode tampilan.

### F10. Hardware Scanner (Tahap 2)
- Skrip lokal Windows (`log.ps1`) dan Linux (`log.sh`) tetap dipakai, di `127.0.0.1:47831`.
- Alamat asal yang diizinkan di kedua skrip diganti ke domain GLaravel.
- Admin melihat perbandingan data lama dan baru, lalu menyimpan.
- Penyimpanan mencatat riwayat scan dan satu catatan Perawatan (kondisi Baik) otomatis. ID scan yang sama ditolak.

### F11. Panduan (Tahap 2)
- Isi panduan dipindahkan, disesuaikan dengan perilaku GLaravel.

### F12. PWA (Tahap 2, opsional)
- Bisa dipasang di layar utama HP.

## 6. Penyamaran data untuk publik

| Data | Aturan |
|---|---|
| Serial | Hanya 4 karakter terakhir terlihat (≤ 4: semua bintang) |
| Nama komputer | 2 karakter awal dan 2 akhir terlihat (≤ 4: semua bintang) |
| Pengguna | `UNIT-Nama` menjadi `UNIT-****`; tanpa tanda `-` semua bintang |
| Perangkat arsip | Tidak tampil di daftar publik |

Penyamaran dilakukan **di server**. Data asli tidak boleh ikut terkirim ke browser publik (termasuk di atribut HTML, JSON, atau pencarian).

## 7. Data

Tabel: `users`, `computers`, `printers`, `maintenance`, `scan_history`, `activity_logs`.

- Kunci utama UUID; `legacy_id` dipertahankan.
- `computers.serial` dan `printers.serial` unik tanpa membedakan huruf besar/kecil dan spasi tepi, sama seperti database asli (indeks unik pada `lower(btrim(serial))`).
- `maintenance` hanya boleh punya salah satu dari `computer_id` atau `printer_id`.
- `status` default `Aktif`; arsip mengisi `status = Arsip`, `archived_at`, `archived_by`.
- Setiap tambah/ubah/arsip dicatat di `activity_logs`.
- Kolom `mp` tidak disimpan lagi; dihitung saat ditampilkan.

**Impor data**: perintah `php artisan glaravel:import` membaca salinan (ekspor/branch) database asli secara read-only, lalu menulis ke database baru. Password lama tidak dipindahkan; Admin membuat password baru.

## 8. Kebutuhan non-fungsional

- Keamanan: CSRF, validasi server, policy Admin, throttle login, rahasia hanya di environment variable.
- Performa: halaman daftar < 2 detik untuk 1.000 perangkat; paginasi di server.
- Mobile dulu: layar 360 px tanpa geser samping halaman; navigasi bawah dengan tombol QR di tengah.
- Bahasa antarmuka Indonesia; zona waktu `Asia/Jakarta`.

## 9. Perbedaan yang ditemukan di aplikasi asli

Perlu keputusan pemilik. Kolom "Usulan" dipakai jika tidak ada keputusan lain.

| # | Temuan | Usulan |
|---|---|---|
| 1 | Layar Hardware Scanner menampilkan status "Ada Perubahan", tetapi fungsi database tidak menyimpan status saat update | Simpan status "Ada Perubahan" |
| 2 | Panduan menyebut PIN 6 digit, kode memakai password minimal 8 karakter | Ikuti kode: password 8 |
| 3 | Format Masa Pakai berbeda antara layar (`th bln hr`) dan database (`tahun bulan`), dan nilai di database bisa usang | Satu format, hitung saat tampil |
| 4 | Untuk publik, komputer tidak muncul di Monitoring per Unit karena nama pengguna tersamar | Ambil unit di server sebelum disamarkan (hanya angka rekap) |
| 5 | Tabel kondisi menghitung perangkat arsip sebagai "Rusak" | Pertahankan, beri keterangan |
| 6 | `architecture.md` menyebut Google Apps Script/Sheets, padahal kode memakai Neon | Abaikan bagian itu |
| 7 | `architecture.md` menyebut ekspor tinta ke Excel, tetapi di `ink.js` hanya ada PDF | PDF saja |

## 10. Tahapan

| Tahap | Isi | Selesai bila |
|---|---|---|
| 0 | Repo baru, Laravel, Tailwind, Tabler, database baru, deploy kosong | Halaman awal tampil di Vercel |
| 1 | F1–F6 | Admin bisa bekerja harian; tes lulus |
| 2 | F7–F12 | Semua fitur asli tersedia |
| 3 | Impor data, uji berdampingan, pindah pemakaian | Jumlah data cocok; pemilik menyetujui |

Aplikasi asli tetap aktif sampai pemilik memutuskan pindah.

## 11. Ukuran keberhasilan

- Jumlah komputer, printer, dan maintenance sama dengan sumber setelah impor.
- Hasil evaluasi dan perhitungan tinta sama dengan aplikasi asli untuk data yang sama.
- Stiker QR lama terbaca.
- Tidak ada data sensitif terlihat oleh publik.

## 12. Pertanyaan terbuka

1. Nama repo dan domain GLaravel? (usulan: repo `glaravel`)
2. Publik tetap boleh melihat data tanpa login? (usulan: ya, seperti sekarang)
3. Keputusan untuk tabel di bagian 9.

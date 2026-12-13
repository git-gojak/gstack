---
name: glaravel-migrasi
description: Gunakan saat memindahkan sebuah modul atau fitur dari repo JavaScript git-gojak/gojak ke Laravel (GLaravel), atau saat mengimpor data lama.
---

# Migrasi modul GoJak ke Laravel

## Peta sumber → tujuan
| File lama | Tujuan Laravel | Tahap |
|---|---|---|
| `index.html`, `js/app.js` | `layouts/app.blade.php`, `routes/web.php` | 1 |
| `api.js`, `js/auth.js`, `functions/auth/*` | Auth Laravel (session) | 1 |
| `functions/api/[[path]].js` | Controller, Form Request, Policy | 1 |
| `js/dashboard.js` | `DashboardController`, `DashboardService` | 1 |
| `js/inventory.js` | `ComputerController`, `PrinterController` | 1 |
| `js/maintenance.js` | `MaintenanceController` (+ JS kecil untuk kamera) | 1–2 |
| `js/inventory-qr.js` | `QrStickerService` | 2 |
| `js/eval.js`, `js/eval-standard.js` | `EvaluationService`, `config/glaravel.php` | 2 |
| `js/ink.js` | `InkRequestService`, view PDF | 2 |
| `js/hardware.js`, `log.ps1`, `log.sh` | `HardwareScanController`, skrip di `public/` | 2 |
| `js/guide.js` | `guide.blade.php` | 2 |
| `css/*.css` | Tailwind (`resources/css/app.css`) | 1 |
| `icons/ui.svg`, `js/icons.js` | Tabler Icons | 1 |
| `sw.js`, `manifest.webmanifest` | PWA (opsional) | 2 |

## Aksi API lama → route
| Aksi lama | Route |
|---|---|
| `computers.list/create/update` | `Route::resource('komputer', ...)` tanpa `destroy` |
| `computers.archive/unarchive` | `PATCH komputer/{computer}/arsip`, `.../aktifkan` |
| `printers.*` | sama seperti komputer |
| `maintenance.list/create` | `GET`, `POST maintenance` |
| `qr.info` | `GET qr/{serial}` (throttle) |
| `hardwareScan.save` | `POST hardware-scan` |
| `inventory.archiveCounts` | dihitung di `DashboardService` |

## Logika yang ada di database lama
Harus dibuat ulang di PHP atau migration:
- `set_maintenance_schedule` → Observer/Service (6 bulan komputer, 3 bulan printer).
- `set_printer_mp` → accessor `Printer::masaPakai`.
- `prevent_maintenance_change` → tidak ada route ubah/hapus, plus exception di model event.
- `audit_row_change` → Observer ke `activity_logs`.
- `qr_lookup` → `QrLookupService` (cocokkan serial persis: komputer dulu, lalu printer; maks. 200 karakter).
- `save_hardware_scan` → `DB::transaction` + `lockForUpdate`: simpan komputer, `scan_history` (data lama, baru, daftar perubahan), dan satu maintenance Perawatan/Baik.
- View `*_public_data` dan kolom `*_public` → `MaskingService`.

## Langkah per modul
1. Baca file lama **utuh**. Catat field, validasi, pesan, hak akses, dan kasus kosong.
2. Cocokkan dengan PRD. Jika berbeda, tanyakan pemilik.
3. Migration + model + factory.
4. Tes dulu untuk aturan bisnis dan hak akses.
5. Service → Form Request → Controller → route.
6. View Blade (ikuti skill `glaravel-ui`).
7. Bandingkan hasil dengan aplikasi lama memakai data contoh yang sama.

## Impor data
- Sumber: branch/ekspor database lama, koneksi `legacy` yang read-only.
- Urutan: `users` → `computers`, `printers` → `maintenance` → `scan_history` → `activity_logs`.
- Buat indeks unik pada `lower(btrim(serial))` untuk komputer dan printer, seperti database lama. Baris yang gagal diimpor dilaporkan, jangan dilewati diam-diam.
- Pertahankan UUID, `legacy_id`, dan `created_at`.
- Matikan observer saat impor agar jadwal dan log tidak dibuat ulang.
- Sediakan `--dry-run`; akhiri dengan perbandingan jumlah baris per tabel.

## Selesai bila
- [ ] Semua perilaku modul lama ada, atau tercatat sengaja diubah.
- [ ] Publik tidak bisa menulis dan tidak melihat data asli.
- [ ] Tes lulus, dark/light dan mobile sudah dicek.

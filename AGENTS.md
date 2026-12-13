# AGENTS.md — GLaravel

Panduan untuk agen AI yang mengerjakan repo ini. Baca `docs/PRD.md` sebelum mengubah kode. Rancangan dasbor ada di `docs/desain/`.

## Proyek
GLaravel = penulisan ulang GoJak TechOps (inventaris dan maintenance komputer/printer).
Stack: PHP 8.3+, Laravel 13, Blade, Tailwind CSS v4, Alpine.js, Tabler Icons, PostgreSQL (Neon), deploy Vercel (container).

## Aturan wajib
1. Repo `git-gojak/gojak` dan database Neon project `gojak` **hanya dibaca**. Jangan commit, migrasi, atau menulis data ke sana.
2. Jangan menulis rahasia (connection string, `APP_KEY`, password) ke kode atau commit. Pakai `.env`; perbarui `.env.example`.
3. Penyamaran data publik dilakukan di server (PRD bagian 6).
4. Riwayat maintenance append-only: tidak ada route ubah/hapus.
5. Perangkat tidak dihapus, hanya diarsipkan.
6. Setiap tampilan harus benar di dark dan light, di layar 360 px dan desktop. Warna hanya lewat variabel tema (palet Netral), ikon Tabler gaya garis; lihat skill `glaravel-ui`.
7. Jangan `migrate:fresh`, `db:wipe`, atau `DROP` pada database selain lokal/tes tanpa izin pemilik.
8. Jika aplikasi asli dan PRD berbeda, tanyakan; jangan menebak.

## Skill
| Pakai saat | Skill |
|---|---|
| Memindahkan satu modul dari repo lama | `.claude/skills/glaravel-migrasi` |
| Membuat atau mengubah tampilan | `.claude/skills/glaravel-ui` |
| Evaluasi, jadwal, tinta, masa pakai, penyamaran | `.claude/skills/glaravel-aturan-bisnis` |

## Struktur
```text
app/
  Http/Controllers/   tipis: validasi, panggil service, kembalikan view
  Http/Requests/      validasi
  Models/             Computer, Printer, Maintenance, ScanHistory, ActivityLog, User
  Services/           EvaluationService, InkRequestService, MaskingService, ...
  Policies/
config/glaravel.php   standar evaluasi, harga tinta
resources/views/      layouts/, components/, per modul
resources/css/app.css token tema
database/migrations/
tests/Feature, tests/Unit
```

## Perintah
```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
composer run dev        # server + Vite
php artisan test
vendor/bin/pint         # rapikan kode
npm run build
```

## Konvensi
- Nama class, tabel, variabel: ikuti kebiasaan Laravel. Kolom database lama (Indonesia) dipertahankan.
- Teks antarmuka: Bahasa Indonesia.
- Query lewat Eloquent; jangan menyusun SQL dari input pengguna.
- Output Blade pakai `{{ }}`; `{!! !!}` dilarang untuk data pengguna.
- Zona waktu `Asia/Jakarta`.

## Alur kerja
1. Satu modul = satu branch = satu PR kecil.
2. Tulis atau perbarui tes bersama kode.
3. Sebelum selesai: `php artisan test`, `vendor/bin/pint --test`, `npm run build`, cek dark/light di layar HP.
4. Laporkan apa yang berubah, apa yang diuji, dan apa yang belum.
5. Pemilik proyek pemula dan sering memakai HP: jelaskan dalam Bahasa Indonesia sederhana, langkah demi langkah.

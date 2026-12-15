# GLaravel

Penulisan ulang GoJak TechOps (inventaris dan maintenance komputer serta printer) dengan Laravel, PHP, Tailwind CSS, dan ikon Tabler. Tema Netral, mendukung dark dan light.

**Status:** Dasbor mengikuti rancangan di `docs/desain/` dan membaca database Neon `gojak-next` (hanya baca), tayang di https://glaravel-gojak.vercel.app. Login Admin (Neon Auth), ganti password, dan reset lewat email sudah ada. Halaman Maintenance (lihat riwayat dan catat maintenance oleh Admin) sudah ada. Halaman Komputer (lihat daftar; Admin bisa tambah, ubah, arsip, aktifkan lagi) sudah ada. Halaman Printer (lihat daftar, masa pakai otomatis; Admin bisa tambah, ubah, arsip, aktifkan lagi) sudah ada. Tahap 1 selesai dengan halaman Panduan.

## Isi
- [PRD](docs/PRD.md): kebutuhan dan tahapan
- [AGENTS.md](AGENTS.md): aturan untuk agen AI
- `.claude/skills/`: skill migrasi, tampilan, dan aturan bisnis
- `docs/desain/`: rancangan dasbor (data contoh)

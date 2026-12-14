---
name: glaravel-ui
description: Gunakan saat membuat atau mengubah tampilan GLaravel (Blade, Tailwind v4, ikon Tabler, tema dark dan light, layout HP).
---

# UI GLaravel

## Token tema (`resources/css/app.css`)
Palet yang dipilih pemilik: **Netral**. Aksen tidak berwarna; hijau, kuning, merah hanya untuk status.

```css
@import "tailwindcss";
@custom-variant dark (&:where(.dark, .dark *));

:root {
  --bg-main:#f5f5f4; --bg-panel:#ffffff; --bg-input:#efefed;
  --text-main:#1c1917; --text-secondary:#57534e; --line:#e2e0dd;
  --primary:#292524; --on-primary:#ffffff;
  --ok:#0f7350; --warn:#805600; --bad:#b32f2a;
  color-scheme:light;
}
.dark {
  --bg-main:#0f0e0d; --bg-panel:#1b1a18; --bg-input:#131211;
  --text-main:#f5f5f4; --text-secondary:#a8a29e; --line:rgb(214 211 209 / .14);
  --primary:#e7e5e4; --on-primary:#1c1917;
  --ok:#22c78b; --warn:#f2bd4b; --bad:#f87878;
  color-scheme:dark;
}
@theme inline {
  --color-main:var(--bg-main); --color-panel:var(--bg-panel); --color-input:var(--bg-input);
  --color-ink:var(--text-main); --color-muted:var(--text-secondary); --color-line:var(--line);
  --color-primary:var(--primary); --color-on-primary:var(--on-primary); --color-ok:var(--ok);
  --color-warn:var(--warn); --color-bad:var(--bad);
}
```

Pakai `bg-panel`, `text-ink`, `border-line`; tombol utama `bg-primary text-on-primary`. Karena aksen netral, menu aktif dan tautan juga harus dibedakan dengan tebal huruf, latar, atau garis bawah. Jangan menulis warna hex di view.

## Anti kedip tema
Taruh di `<head>` sebelum CSS:

```html
<script>
  (function () {
    var t = null;
    try { t = localStorage.getItem('theme'); } catch (e) {}
    var dark = t === 'dark' || (t !== 'light' && matchMedia('(prefers-color-scheme: dark)').matches);
    document.documentElement.classList.toggle('dark', dark);
  })();
</script>
```

Tombol tema punya dua pilihan: `light` dan `dark` (sesuai `docs/desain`). Selama kunci `theme` belum ada, ikuti tema perangkat.

## Ikon Tabler
Gunakan gaya **garis** (outline), bukan isi penuh.

```bash
composer require secondnetwork/blade-tabler-icons
```
```blade
<x-tabler-device-desktop class="size-5" aria-hidden="true" />
```

| Fungsi | Ikon |
|---|---|
| Dashboard | `layout-dashboard` |
| Komputer | `device-desktop` |
| Printer | `printer` |
| Maintenance | `tool` |
| Panduan | `book` |
| QR | `qrcode` |
| Tambah / Ubah | `plus` / `pencil` |
| Arsip / Aktifkan | `archive` / `archive-off` |
| Cari / Muat ulang | `search` / `refresh` |
| Terang / Gelap | `sun` / `moon` |

Tombol yang hanya berisi ikon wajib punya `aria-label`.

## Layout
- Desktop: sidebar 248 px + header.
- HP: navigasi bawah (Home, Komputer, **QR**, Printer, Maintenance); Panduan lewat menu.
- Tabel lebar dibungkus `overflow-x-auto`; halaman tidak boleh geser samping.
- Target sentuh minimal 44 px; input minimal 16 px agar HP tidak zoom.
- Modal tidak melebihi tinggi layar dan bisa digulir.

## Komponen
Buat sekali di `resources/views/components/`: `button`, `card`, `stat-card`, `table`, `modal`, `field`, `badge`, `empty-state`, `theme-toggle`.
Status selalu memakai teks/ikon, bukan warna saja.

## Cek sebelum selesai
- [ ] Dark dan light terbaca (kontras AA)
- [ ] 360 px dan desktop rapi
- [ ] Ada keadaan kosong, memuat, dan gagal
- [ ] Elemen Admin tidak dirender untuk publik (`@can`, bukan disembunyikan CSS)

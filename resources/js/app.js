//

// Alpine.js sekarang disediakan dan dijalankan oleh Livewire (lihat @livewireScripts
// di layout). Jangan impor/start Alpine sendiri di sini — kalau dobel, Alpine akan
// jalan dua kali dan sebagian x-data bisa rusak.

// PWA (PRD F12, opsional): daftar service worker supaya bisa dipasang di layar utama.
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {
            // Gagal mendaftar tidak masalah — aplikasi tetap jalan seperti biasa di browser.
        });
    });
}

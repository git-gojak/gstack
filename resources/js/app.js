//

import Alpine from 'alpinejs';
window.Alpine = Alpine;
Alpine.start();

// PWA (PRD F12, opsional): daftar service worker supaya bisa dipasang di layar utama.
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {
            // Gagal mendaftar tidak masalah — aplikasi tetap jalan seperti biasa di browser.
        });
    });
}

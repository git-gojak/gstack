// Service worker GLaravel (PRD F12, opsional): hanya supaya aplikasi bisa dipasang
// di layar utama HP. TIDAK menyimpan cache halaman (HTML) atau data dari database —
// penyamaran data publik dilakukan di server (AGENTS.md), jadi halaman yang sudah
// dirender untuk satu orang tidak boleh terpakai ulang untuk orang lain lewat cache.
// Hanya aset statis (build Vite, ikon, manifest) yang disimpan, dan selalu diperbarui
// di latar belakang (stale-while-revalidate).

const CACHE_NAME = 'glaravel-aset-v1';

function bolehDicache(url) {
    return url.pathname.startsWith('/build/')
        || url.pathname.startsWith('/icons/')
        || url.pathname === '/manifest.webmanifest'
        || url.pathname === '/favicon.ico';
}

self.addEventListener('install', () => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key))))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') return;

    const url = new URL(request.url);
    if (url.origin !== self.location.origin || !bolehDicache(url)) return;

    event.respondWith(
        caches.open(CACHE_NAME).then((cache) => cache.match(request).then((tersimpan) => {
            const dariJaringan = fetch(request)
                .then((respons) => {
                    if (respons && respons.ok) cache.put(request, respons.clone());

                    return respons;
                })
                .catch(() => tersimpan || Response.error());

            return tersimpan || dariJaringan;
        })),
    );
});

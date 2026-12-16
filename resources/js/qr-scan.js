// Pemindai QR (PRD F7). Memakai kamera lalu pindah ke halaman hasil (/qr/{serial}).
import { Html5Qrcode } from 'html5-qrcode';

function status(teks) {
    const el = document.getElementById('qr-status');
    if (el) {
        const span = el.querySelector('span');
        if (span) span.textContent = teks;
    }
}

async function mulai() {
    const wadah = document.getElementById('qr-reader');
    if (!wadah) return;

    if (typeof Html5Qrcode === 'undefined') {
        status('Pemindai QR gagal dimuat. Periksa koneksi internet lalu muat ulang halaman.');
        return;
    }

    const basis = wadah.dataset.infoBase || '/qr';
    const scanner = new Html5Qrcode('qr-reader');
    let selesai = false;

    try {
        await scanner.start(
            { facingMode: 'environment' },
            { fps: 10, qrbox: { width: 250, height: 250 }, aspectRatio: 1 },
            async (teksTerbaca) => {
                if (selesai) return;
                selesai = true;

                status('QR terbaca. Memeriksa inventaris...');

                try {
                    await scanner.stop();
                    await scanner.clear();
                } catch (error) {
                    // Kamera sudah ditutup atau gagal berhenti — tidak masalah, tetap lanjut.
                }

                window.location.href = basis + '/' + encodeURIComponent(teksTerbaca.trim());
            },
            () => {
                // Dipanggil berulang kali saat belum ada QR terbaca — tidak perlu ditangani.
            },
        );

        status('Arahkan kamera ke stiker QR.');
    } catch (error) {
        console.error('Pemindai QR:', error);
        status('Kamera tidak dapat dibuka. Periksa izin kamera browser.');
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mulai);
} else {
    mulai();
}

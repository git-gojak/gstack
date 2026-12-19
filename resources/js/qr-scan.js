// Pemindai QR (PRD F7). Memakai kamera lalu pindah ke halaman hasil (/qr/{serial}).
import { Html5Qrcode } from 'html5-qrcode';

function status(teks) {
    const el = document.getElementById('qr-status');
    if (el) {
        const span = el.querySelector('span');
        if (span) span.textContent = teks;
    }
}

let scannerAktif = null;

function berhenti() {
    if (!scannerAktif) return;
    const scanner = scannerAktif;
    scannerAktif = null;
    scanner.stop().then(() => scanner.clear()).catch(() => {
        // Kamera sudah ditutup atau gagal berhenti — tidak masalah, kita sedang pindah halaman.
    });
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
    scannerAktif = scanner;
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
                scannerAktif = null;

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

// 'livewire:navigated' jalan setelah halaman pertama dimuat MAUPUN setelah
// pindah halaman lewat wire:navigate — jadi kamera selalu dinyalakan ulang.
// 'livewire:navigating' jalan sesaat sebelum pindah halaman, dipakai untuk
// mematikan kamera supaya tidak tetap menyala di latar belakang.
document.addEventListener('livewire:navigated', mulai);
document.addEventListener('livewire:navigating', berhenti);

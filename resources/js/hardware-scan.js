// Hardware Scanner (PRD F10). Mengambil data dari skrip lokal (log.ps1 / log.sh) yang
// jalan di http://127.0.0.1:47831, membandingkan dengan data lama, lalu mengisi formulir.

const SCANNER_URL = 'http://127.0.0.1:47831/scan';

// [kunci internal, label tampilan, kunci dari skrip lokal]
const BIDANG = [
    ['komputer', 'Nama Komputer', 'computerName'],
    ['merek', 'Merek', 'manufacturer'],
    ['model', 'Model', 'model'],
    ['cpu', 'CPU', 'cpu'],
    ['core', 'Core', 'core'],
    ['thread', 'Thread', 'thread'],
    ['ram', 'RAM', 'ram'],
    ['storage', 'Storage', 'storage'],
    ['gpu', 'GPU', 'gpu'],
    ['os', 'Operating System', 'operatingSystem'],
];

function buatScanId() {
    if (window.crypto && typeof window.crypto.randomUUID === 'function') {
        return window.crypto.randomUUID();
    }

    return 'hwscan-' + Date.now() + '-' + Math.random().toString(16).slice(2);
}

function tampilkan(el, tampil) {
    if (el) el.style.display = tampil ? (el.dataset.tampil || 'block') : 'none';
}

function status(teks) {
    const el = document.getElementById('hw-status');
    if (el) {
        const span = el.querySelector('span');
        if (span) span.textContent = teks;
    }
}

async function mulai() {
    const petunjuk = document.getElementById('hw-petunjuk');
    const form = document.getElementById('hw-form');
    const tombolCoba = document.getElementById('hw-coba-lagi');

    if (!form) return;

    tampilkan(petunjuk, false);
    tampilkan(form, false);
    status('Menghubungi pemindai lokal...');

    let hasil;
    try {
        const kontrol = new AbortController();
        const batas = setTimeout(() => kontrol.abort(), 6000);
        const respons = await fetch(SCANNER_URL, { mode: 'cors', credentials: 'omit', signal: kontrol.signal });
        clearTimeout(batas);

        if (!respons.ok) throw new Error('Pemindai lokal menolak permintaan.');
        const json = await respons.json();
        if (!json.success || !json.data) throw new Error('Data pemindai tidak valid.');
        hasil = json.data;
    } catch (error) {
        status('Pemindai lokal tidak terhubung.');
        tampilkan(petunjuk, true);
        return;
    }

    const serial = (hasil.assetSerialID || '').trim();
    if (!serial || serial === '-') {
        status('Serial komputer tidak terbaca oleh pemindai.');
        tampilkan(petunjuk, true);
        return;
    }

    status('Memeriksa data lama di inventaris...');

    let lama = null;
    try {
        const respons = await fetch('/hardware-scan/cek/' + encodeURIComponent(serial), {
            headers: { Accept: 'application/json' },
        });
        const json = await respons.json();
        lama = json.ada ? json.komputer : null;
    } catch (error) {
        // Gagal memeriksa data lama tidak menghentikan proses — anggap komputer baru.
        lama = null;
    }

    document.getElementById('hw-scan_id').value = buatScanId();
    document.getElementById('hw-serial').value = serial;
    document.getElementById('hw-scan_terakhir').value = hasil.scannedAt || '';

    const isi = document.getElementById('hw-perbandingan-isi');
    isi.innerHTML = '';

    for (const [kunci, label, kunciSumber] of BIDANG) {
        const nilaiBaru = (hasil[kunciSumber] ?? '-') || '-';
        document.getElementById('hw-' + kunci).value = nilaiBaru === '-' ? '' : nilaiBaru;

        const nilaiLama = lama && lama[kunci] ? String(lama[kunci]) : '-';
        const berubah = lama !== null && nilaiLama !== nilaiBaru;

        const tr = document.createElement('tr');
        tr.className = 'border-b border-line last:border-0' + (berubah ? ' text-warn' : '');
        tr.innerHTML = '<td class="p-2 font-semibold">' + label + '</td>'
            + '<td class="p-2 break-all">' + (lama ? nilaiLama : '—') + '</td>'
            + '<td class="p-2 break-all">' + nilaiBaru + '</td>';
        isi.appendChild(tr);
    }

    document.getElementById('pengguna').value = lama && lama.pengguna ? lama.pengguna : '';

    const kotakTahun = document.getElementById('hw-tahun');
    if (lama) {
        tampilkan(kotakTahun, false);
        document.getElementById('tahun').removeAttribute('required');
    } else {
        tampilkan(kotakTahun, true);
        document.getElementById('tahun').setAttribute('required', 'required');
    }

    status(lama ? 'Komputer "' + (lama.komputer || serial) + '" ditemukan. Bandingkan lalu simpan.' : 'Komputer baru — serial ' + serial + ' belum ada di inventaris.');
    tampilkan(form, true);

    if (tombolCoba) tombolCoba.onclick = mulai;
}

// 'livewire:navigated' jalan setelah halaman pertama dimuat MAUPUN setelah
// pindah halaman lewat wire:navigate, supaya pemindaian selalu otomatis mulai.
document.addEventListener('livewire:navigated', () => {
    const tombolCoba = document.getElementById('hw-coba-lagi');
    if (tombolCoba) tombolCoba.onclick = mulai;

    mulai();
});

<?php

return [
    // 'contoh' = data dummy (app/Support/DataContoh.php), 'database' = baca dari database.
    'sumber_data' => env('GLARAVEL_DATA', 'contoh'),

    // Alamat layanan login Neon Auth.
    'neon_auth_url' => env('NEON_AUTH_BASE_URL'),

    // Tata letak stiker QR A4 (PRD F7). Satuan milimeter kecuali disebut lain.
    'qr_stiker' => [
        'kolom' => 10,
        'baris_per_halaman' => 11,
        'lebar' => 18.8,
        'tinggi' => 25.5,
        'margin_kiri' => 4,
        'margin_atas' => 4,
        'celah_x' => 1.5,
        'celah_y' => 1.2,
        'ukuran_qr_px' => 300,
        'margin_qr_px' => 8,
        'maks_pilihan' => 500,
    ],

    // Pengajuan tinta (PRD F9). Harga per botol, Rupiah.
    'tinta' => [
        'harga' => [
            '001' => ['BK' => 225000, 'C' => 110000, 'M' => 110000, 'Y' => 110000],
            '003' => ['BK' => 110000, 'C' => 110000, 'M' => 110000, 'Y' => 110000],
            '664' => ['BK' => 100000, 'C' => 100000, 'M' => 100000, 'Y' => 100000],
        ],
        'botol_per_printer' => ['BK' => 2, 'C' => 1, 'M' => 1, 'Y' => 1],
        'jumlah_tahap' => 4,
    ],
];

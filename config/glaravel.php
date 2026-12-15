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
];

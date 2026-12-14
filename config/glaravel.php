<?php

return [
    // 'contoh' = data dummy (app/Support/DataContoh.php), 'database' = baca dari database.
    'sumber_data' => env('GLARAVEL_DATA', 'contoh'),

    // Alamat layanan login Neon Auth.
    'neon_auth_url' => env('NEON_AUTH_BASE_URL'),
];

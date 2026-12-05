<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Dual-Mode Guard
    |--------------------------------------------------------------------------
    | Route /vuln/* hanya boleh aktif di localhost. Di VM/HTTPS (produksi)
    | nilai ini WAJIB false sehingga seluruh /vuln/* mengembalikan 404.
    */
    'enable_vuln_routes' => env('ENABLE_VULN_ROUTES', false),

    'vuln_allowed_ips' => ['127.0.0.1', '::1'],

    /*
    |--------------------------------------------------------------------------
    | Kunci Enkripsi Data Sensitif (AES-256-GCM)
    |--------------------------------------------------------------------------
    | 64 karakter hex (32 byte). Dipakai oleh App\Services\AesGcmService pada
    | TICKET-05. Jangan pernah isi nilai asli di file yang di-commit.
    */
    'data_encryption_key' => env('DATA_ENCRYPTION_KEY'),
];

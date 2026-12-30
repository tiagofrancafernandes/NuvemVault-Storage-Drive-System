<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Supported Locales
    |--------------------------------------------------------------------------
    */
    'locales' => ['pt-BR', 'en-US'],
    'default_locale' => 'pt-BR',

    /*
    |--------------------------------------------------------------------------
    | Drive Defaults
    |--------------------------------------------------------------------------
    */
    'storage_disk' => env('NUVEMVAULT_DISK', 'local'),
    'max_pinned_folders' => 3,
    'max_batch_move_items' => (int) env('NUVEMVAULT_MAX_BATCH_MOVE', 100),
    'comments_per_page' => (int) env('NUVEMVAULT_COMMENTS_PER_PAGE', 10),
    'trash_retention_days' => 30,
    'max_upload_size_mb' => (int) env('NUVEMVAULT_MAX_UPLOAD_MB', 512),

    /*
    |--------------------------------------------------------------------------
    | Lifetime Storage Pricing (BRL)
    |--------------------------------------------------------------------------
    | Base price per GB in cents (e.g. 200 = R$ 2,00 / GB).
    | Progressive volume discounts apply automatically.
    */
    'lifetime_storage' => [
        'currency' => 'BRL',
        'price_per_gb_cents' => 200,
        'min_mb' => 500,
        'presets_mb' => [500, 1024, 1536, 3072, 5120, 15360, 30720, 51200],
        'discount_tiers' => [
            ['min_gb' => 50, 'discount_percent' => 35],
            ['min_gb' => 30, 'discount_percent' => 25],
            ['min_gb' => 15, 'discount_percent' => 20],
            ['min_gb' => 5, 'discount_percent' => 10],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Demo Account Policy
    |--------------------------------------------------------------------------
    */
    'demo' => [
        'email' => env('DEMO_USER_EMAIL', 'demo@mail.com'),
        'password' => env('DEMO_USER_PASSWORD', 'password'),
        'max_upload_size_mb' => (int) env('DEMO_MAX_UPLOAD_MB', 5),
        'allowed_extensions' => [
            'pdf',
            'docx',
            'xlsx',
            'csv',
            'pptx',
            'png',
            'jpg',
            'jpeg',
            'webp',
            'txt',
            'mp4',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | ClamAV Virus Scanning
    |--------------------------------------------------------------------------
    */
    'clamav' => [
        'enabled' => (bool) env('CLAMAV_ENABLED', true),
        'binary' => env('CLAMAV_BINARY', '/bin/clamscan'),
        'scan_on_upload' => (bool) env('CLAMAV_SCAN_ON_UPLOAD', false),
        'timeout_seconds' => (int) env('CLAMAV_TIMEOUT', 60),
    ],
];

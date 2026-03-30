<?php

return [
    'definitions' => [
        'application_window_enabled' => [
            'default' => false,
        ],
        'application_start_at' => [
            'default' => null,
        ],
        'application_end_at' => [
            'default' => null,
        ],
        'max_file_size_mb' => [
            'default' => 5,
        ],
        'allowed_mime_types' => [
            'default' => [
                'application/pdf',
                'image/jpeg',
                'image/png',
            ],
        ],
        'candidate_verification_enabled' => [
            'default' => true,
        ],
        'import_enabled' => [
            'default' => true,
        ],
    ],
];

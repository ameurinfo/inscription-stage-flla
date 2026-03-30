<?php

return [
    'candidate_access' => [
        'ttl_minutes' => (int) env('CANDIDATE_ACCESS_TTL_MINUTES', 30),
        'max_failed_attempts' => (int) env('CANDIDATE_MAX_FAILED_ATTEMPTS', 5),
        'lock_minutes' => (int) env('CANDIDATE_LOCK_MINUTES', 15),
    ],
    'verification_rate_limit' => [
        'max_attempts_per_minute' => (int) env('VERIFY_RATE_LIMIT_PER_MINUTE', 10),
    ],
    'uploads' => [
        'disk' => env('APPLICATION_FILESYSTEM_DISK', 'applications'),
        'max_size_kb' => (int) env('APPLICATION_FILE_MAX_SIZE_KB', 5120),
        'allowed_mimes' => [
            'application/pdf',
            'image/jpeg',
            'image/png',
        ],
    ],
];
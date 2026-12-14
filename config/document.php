<?php

$allowedMimesRaw = env(
    'DOCUMENT_ALLOWED_MIMES',
    'application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document'
);

$allowedMimes = array_values(array_filter(array_map('trim', explode(',', (string) $allowedMimesRaw))));

return [
    'max_file_size_kb' => (int) env('DOCUMENT_MAX_FILE_SIZE_KB', 20480),

    'allowed_mimes' => $allowedMimes,

    'allowed_extensions' => ['pdf', 'docx'],

    'storage_disk' => (string) env('DOCUMENT_STORAGE_DISK', 'local'),

    'auth' => [
        'max_login_attempts' => (int) env('AUTH_MAX_LOGIN_ATTEMPTS', 5),
        'lockout_seconds' => (int) env('AUTH_LOCKOUT_SECONDS', 900),
    ],
];

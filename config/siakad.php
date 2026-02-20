<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Session Timeout
    |--------------------------------------------------------------------------
    | Durasi inaktivitas (dalam menit) sebelum user otomatis logout.
    | Override via .env: SIAKAD_SESSION_TIMEOUT=120
    */
    'session_timeout' => env('SIAKAD_SESSION_TIMEOUT', 120),

    /*
    |--------------------------------------------------------------------------
    | Login Rate Limiting
    |--------------------------------------------------------------------------
    */
    'login_max_attempts' => env('SIAKAD_LOGIN_MAX_ATTEMPTS', 5),
    'login_decay_seconds' => env('SIAKAD_LOGIN_DECAY_SECONDS', 60),

    /*
    |--------------------------------------------------------------------------
    | Password Policy
    |--------------------------------------------------------------------------
    */
    'password_min_length'    => 8,
    'password_require_upper' => true,
    'password_require_number' => true,
];

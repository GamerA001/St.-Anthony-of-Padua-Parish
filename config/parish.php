<?php

return [

    'lockout_ladder_seconds' => [900, 1800, 3600, 18000, 86400],
    'lockout_clean_window' => 86400,   // 24h mula sa pagtatapos ng lockout
    'max_attempts' => 5,
    'decay_seconds' => 900,
    'otp_ttl_seconds' => 300,
    'otp_cooldown_seconds' => 60,
    'otp_request_max' => 5,            // per 900s, normal + resend pinagsama
    'session_window_seconds' => 300,   // otp_session, handover, succession windows
    'lock_hold_seconds' => 15,
    'lock_wait_seconds' => 5,
    'inactivity_seconds' => 1800,

    'upload' => [
        'allowed_mimes' => ['image/jpeg', 'image/png'],
        'max_file_mb' => 10,
        'max_files_per_request' => 20, // tugma sa PHP max_file_uploads=20
        'max_total_mb' => 40,          // kabuuang laki bawat upload
    ],

    'per_page' => [
        'clergies' => 10,
        'albums' => 6,
        'areas' => 6,
        'chapels' => 10,
        'audit_logs' => 10,
        'public_albums' => 6,
    ],

    'default_images' => [
        'album' => 'resources/images/background/hero-bg-1.jpeg',
        'chapel' => 'resources/images/background/hero-bg-1.jpeg',
        'clergy' => 'resources/images/background/hero-bg-1.jpeg',
    ],

    'seed_admin' => [
        'email' => env('ADMIN_SEED_EMAIL'),
        'firstname' => env('ADMIN_SEED_FIRSTNAME'),
        'lastname' => env('ADMIN_SEED_LASTNAME'),
        'password' => env('ADMIN_SEED_PASSWORD'),
    ],

];

<?php

return [
    'fonnte_token' => env('FONNTE_TOKEN'),
    'alert_threshold' => (int) env('QUEUE_ALERT_THRESHOLD', 5),
    'cancel_cutoff_hours' => 2,

    // Email OTP for login and registration.
    'otp' => [
        'mailer'          => env('MEDIORA_OTP_MAILER'),
        'enabled'         => (bool) env('MEDIORA_OTP_ENABLED', true),
        'length'          => 6,
        'ttl_minutes'     => (int) env('MEDIORA_OTP_TTL', 10),
        'max_attempts'    => 5,    // wrong codes before the code is thrown away
        'resend_cooldown' => 60,   // seconds between two emails
    ],
];

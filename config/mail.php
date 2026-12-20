<?php

return [
    'mailers' => [
        'gmail' => [
            'transport' => 'smtp',
            'scheme' => 'smtps',
            'host' => 'smtp.gmail.com',
            'port' => 465,
            'username' => env('MEDIORA_OTP_GMAIL_ADDRESS'),
            'password' => env('MEDIORA_OTP_GMAIL_PASSWORD'),
            'from' => [
                'address' => env('MEDIORA_OTP_GMAIL_ADDRESS'),
                'name' => env('MAIL_FROM_NAME', 'MEDIORA'),
            ],
        ],
    ],
];

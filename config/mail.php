<?php

return [
    'default' => env('MAIL_MAILER', 'smtp'),
    'mailers' => [
        'smtp' => [
            'transport' => 'smtp',
            'scheme' => env('MAIL_SCHEME'),
            'host' => env('MAIL_HOST', '127.0.0.1'),
            'port' => env('MAIL_PORT', 1025),
            'username' => env('MAIL_USERNAME'),
            'password' => env('MAIL_PASSWORD'),
            'timeout' => 5,
        ],
    ],
    'from' => [
        'address' => env('MAIL_FROM_ADDRESS', 'tucontrol@example.test'),
        'name' => env('MAIL_FROM_NAME', 'TUCONTROL'),
    ],
    'preview_url' => env('MAIL_PREVIEW_URL'),
];

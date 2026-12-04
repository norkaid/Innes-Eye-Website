<?php

return [
    // smtp: real delivery · log: written to storage/logs/app.log, not delivered · empty: email off
    'mailer' => env('MAIL_MAILER', 'log'),
    // smtps (port 465, implicit TLS) or smtp (port 587 / 25, STARTTLS when offered)
    'scheme' => env('MAIL_SCHEME', 'smtps'),
    'host' => env('MAIL_HOST', '127.0.0.1'),
    'port' => (int) env('MAIL_PORT', 465),
    'username' => env('MAIL_USERNAME'),
    'password' => env('MAIL_PASSWORD'),
    'timeout' => 15,
    'from' => [
        'address' => env('MAIL_FROM_ADDRESS', 'no-reply@example.com'),
        'name' => env('MAIL_FROM_NAME', env('APP_NAME', 'Innes Eye & Visioncare Centre')),
    ],
];

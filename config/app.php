<?php

return [
    'name' => env('APP_NAME', 'Innes Eye & Visioncare Centre'),
    // local | production | testing
    'env' => env('APP_ENV', 'production'),
    'debug' => (bool) env('APP_DEBUG', false),
    'url' => rtrim((string) env('APP_URL', 'http://localhost:8000'), '/'),
    // Secret used to sign links and encrypt small values. Create with: php bin/innes key:generate
    'key' => env('APP_KEY', ''),
    'timezone' => env('APP_TIMEZONE', 'Africa/Accra'),
    'force_https' => (bool) env('FORCE_HTTPS', false),
    // "*" trusts any proxy, or a comma-separated list of proxy IP addresses.
    'trusted_proxies' => env('TRUSTED_PROXIES'),

    'session' => [
        'lifetime_minutes' => (int) env('SESSION_LIFETIME', 120),
        'secure_cookie' => (bool) env('SESSION_SECURE_COOKIE', false),
        'cookie' => env('SESSION_COOKIE', 'innes_session'),
    ],
];

<?php

declare(strict_types=1);

use App\Support\Env;

return [
    'app' => [
        'name' => 'bank-proxy',
        'version' => '1.0',
        'env' => Env::get('APP_ENV', 'production'),
        'debug' => Env::bool('APP_DEBUG', false),
    ],
    'auth' => [
        'api_key' => Env::get('API_KEY', ''),
    ],
    'upstream' => [
        // Primary banking upstream. Future: add named upstreams here.
        'default' => [
            'base_url' => rtrim((string) Env::get('BANK_BASE_URL', ''), '/'),
            'timeout' => Env::float('TIMEOUT', 60.0),
            'verify_ssl' => Env::bool('VERIFY_SSL', true),
        ],
    ],
    'logging' => [
        'path' => __DIR__ . '/../logs/app.log',
        'level' => Env::get('LOG_LEVEL', 'info'),
    ],
    // Future: IP whitelist (comma-separated in .env)
    'security' => [
        'ip_whitelist' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) Env::get('IP_WHITELIST', ''))
        ))),
    ],
];

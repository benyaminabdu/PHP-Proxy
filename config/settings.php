<?php

declare(strict_types=1);

use App\Services\ConfigStore;

/**
 * @return callable(ConfigStore): array<string, mixed>
 */
return static function (ConfigStore $configStore): array {
    $config = $configStore->all();

    return [
        'app' => [
            'name' => 'bank-proxy',
            'version' => '1.0',
            'env' => 'production',
            'debug' => $config['app_debug'],
            'configured' => $configStore->isConfigured(),
        ],
        'auth' => [
            'api_key' => $config['api_key'],
        ],
        'upstream' => [
            'default' => [
                'base_url' => $config['bank_base_url'],
                'timeout' => $config['timeout'],
                'verify_ssl' => $config['verify_ssl'],
            ],
        ],
        'logging' => [
            'path' => __DIR__ . '/../logs/app.log',
            'level' => $config['log_level'],
        ],
        'security' => [
            'ip_whitelist' => [],
        ],
        'config' => $config,
    ];
};

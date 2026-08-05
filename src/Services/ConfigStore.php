<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * Persists runtime configuration to storage/config.json (no .env required).
 */
final class ConfigStore
{
    public const DEFAULTS = [
        'api_key' => '',
        'bank_base_url' => 'https://10.0.0.25',
        'timeout' => 60.0,
        'verify_ssl' => true,
        'app_debug' => false,
        'log_level' => 'info',
    ];

    public function __construct(
        private readonly string $configPath,
    ) {
    }

    public function path(): string
    {
        return $this->configPath;
    }

    public function exists(): bool
    {
        return is_file($this->configPath);
    }

    public function isConfigured(): bool
    {
        $config = $this->all();

        return $config['api_key'] !== '' && $config['bank_base_url'] !== '';
    }

    /**
     * @return array{
     *     api_key: string,
     *     bank_base_url: string,
     *     timeout: float,
     *     verify_ssl: bool,
     *     app_debug: bool,
     *     log_level: string,
     *     configured_at?: string|null
     * }
     */
    public function all(): array
    {
        if (!$this->exists()) {
            return self::DEFAULTS + ['configured_at' => null];
        }

        $raw = file_get_contents($this->configPath);
        if ($raw === false || $raw === '') {
            return self::DEFAULTS + ['configured_at' => null];
        }

        try {
            /** @var array<string, mixed> $decoded */
            $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return self::DEFAULTS + ['configured_at' => null];
        }

        return $this->normalize($decoded);
    }

    /**
     * @param array<string, mixed> $input
     * @return array{
     *     api_key: string,
     *     bank_base_url: string,
     *     timeout: float,
     *     verify_ssl: bool,
     *     app_debug: bool,
     *     log_level: string,
     *     configured_at: string
     * }
     */
    public function save(array $input): array
    {
        $config = $this->normalize($input);
        $config['configured_at'] = date('c');

        $directory = dirname($this->configPath);
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('Unable to create storage directory');
        }

        $json = json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $temp = $this->configPath . '.tmp';

        if (file_put_contents($temp, $json . PHP_EOL, LOCK_EX) === false) {
            throw new RuntimeException('Unable to write configuration file');
        }

        if (!rename($temp, $this->configPath)) {
            @unlink($temp);
            throw new RuntimeException('Unable to finalize configuration file');
        }

        @chmod($this->configPath, 0660);

        return $config;
    }

    /**
     * @param array<string, mixed> $input
     * @return array{
     *     api_key: string,
     *     bank_base_url: string,
     *     timeout: float,
     *     verify_ssl: bool,
     *     app_debug: bool,
     *     log_level: string,
     *     configured_at: string|null
     * }
     */
    private function normalize(array $input): array
    {
        $timeout = (float) ($input['timeout'] ?? self::DEFAULTS['timeout']);
        if ($timeout < 1) {
            $timeout = 1.0;
        }

        $logLevel = strtolower((string) ($input['log_level'] ?? self::DEFAULTS['log_level']));
        if (!in_array($logLevel, ['debug', 'info', 'notice', 'warning', 'error', 'critical', 'alert', 'emergency'], true)) {
            $logLevel = 'info';
        }

        return [
            'api_key' => trim((string) ($input['api_key'] ?? '')),
            'bank_base_url' => rtrim(trim((string) ($input['bank_base_url'] ?? '')), '/'),
            'timeout' => $timeout,
            'verify_ssl' => filter_var($input['verify_ssl'] ?? self::DEFAULTS['verify_ssl'], FILTER_VALIDATE_BOOLEAN),
            'app_debug' => filter_var($input['app_debug'] ?? self::DEFAULTS['app_debug'], FILTER_VALIDATE_BOOLEAN),
            'log_level' => $logLevel,
            'configured_at' => isset($input['configured_at']) ? (string) $input['configured_at'] : null,
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Services\ConfigStore;
use PHPUnit\Framework\TestCase;

final class ConfigStoreTest extends TestCase
{
    private string $path;

    protected function setUp(): void
    {
        $this->path = sys_get_temp_dir() . '/bank-proxy-config-' . uniqid('', true) . '.json';
    }

    protected function tearDown(): void
    {
        if (is_file($this->path)) {
            unlink($this->path);
        }
    }

    public function testDefaultsWhenMissing(): void
    {
        $store = new ConfigStore($this->path);

        $this->assertFalse($store->isConfigured());
        $this->assertSame('https://10.0.0.25', $store->all()['bank_base_url']);
    }

    public function testSaveAndReload(): void
    {
        $store = new ConfigStore($this->path);
        $store->save([
            'api_key' => 'secret-key',
            'bank_base_url' => 'https://bank.local/',
            'timeout' => 45,
            'verify_ssl' => false,
            'app_debug' => true,
            'log_level' => 'debug',
        ]);

        $reloaded = new ConfigStore($this->path);

        $this->assertTrue($reloaded->isConfigured());
        $this->assertSame('secret-key', $reloaded->all()['api_key']);
        $this->assertSame('https://bank.local', $reloaded->all()['bank_base_url']);
        $this->assertSame(45.0, $reloaded->all()['timeout']);
        $this->assertFalse($reloaded->all()['verify_ssl']);
    }
}

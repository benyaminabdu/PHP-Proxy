<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Services\RouteRegistry;
use PHPUnit\Framework\TestCase;

final class RouteRegistryTest extends TestCase
{
    public function testFindByProxyPathExactMatch(): void
    {
        $registry = new RouteRegistry([
            [
                'methods' => ['POST'],
                'proxy_path' => '/payments',
                'upstream_path' => '/api/payments',
                'upstream' => 'default',
            ],
        ]);

        $route = $registry->findByProxyPath('/payments');

        $this->assertNotNull($route);
        $this->assertSame('/api/payments', $route['upstream_path']);
    }

    public function testResolveUpstreamPathSubstitutesArguments(): void
    {
        $registry = new RouteRegistry([]);

        $path = $registry->resolveUpstreamPath('/api/payments/{id}', ['id' => '42']);

        $this->assertSame('/api/payments/42', $path);
    }

    public function testUnknownRouteReturnsNull(): void
    {
        $registry = new RouteRegistry([]);

        $this->assertNull($registry->findByProxyPath('/unknown'));
    }
}

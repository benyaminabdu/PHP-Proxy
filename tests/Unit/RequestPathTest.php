<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Support\RequestPath;
use PHPUnit\Framework\TestCase;
use Slim\Psr7\Factory\ServerRequestFactory;

final class RequestPathTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($_SERVER['SCRIPT_NAME']);
    }

    public function testStripsBasePathCaseInsensitively(): void
    {
        $_SERVER['SCRIPT_NAME'] = '/PHP-Proxy/public/index.php';

        $request = (new ServerRequestFactory())->createServerRequest(
            'GET',
            'http://localhost/php-proxy/public/setup'
        );

        $this->assertSame('/setup', RequestPath::relative($request));
    }

    public function testRootPath(): void
    {
        $_SERVER['SCRIPT_NAME'] = '/PHP-Proxy/public/index.php';

        $request = (new ServerRequestFactory())->createServerRequest(
            'GET',
            'http://localhost/php-proxy/public/'
        );

        $this->assertSame('/', RequestPath::relative($request));
    }

    public function testNoBasePath(): void
    {
        $_SERVER['SCRIPT_NAME'] = '/index.php';

        $request = (new ServerRequestFactory())->createServerRequest(
            'GET',
            'http://localhost/setup'
        );

        $this->assertSame('/setup', RequestPath::relative($request));
    }
}

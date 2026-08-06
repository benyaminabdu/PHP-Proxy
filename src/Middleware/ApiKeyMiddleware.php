<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Exception\UnauthorizedException;
use App\Support\RequestPath;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class ApiKeyMiddleware implements MiddlewareInterface
{
    private const PUBLIC_PATHS = [
        '/',
        '/health',
        '/setup',
        '/setup/login',
        '/setup/logout',
    ];

    /**
     * @param array<string, mixed> $settings
     */
    public function __construct(
        private readonly array $settings,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $path = RequestPath::relative($request);

        if (in_array($path, self::PUBLIC_PATHS, true) || str_starts_with($path, '/setup/')) {
            return $handler->handle($request);
        }

        $expected = (string) ($this->settings['auth']['api_key'] ?? '');
        $provided = $request->getHeaderLine('X-API-Key');

        if ($expected === '' || !hash_equals($expected, $provided)) {
            throw new UnauthorizedException('Invalid or missing API key');
        }

        return $handler->handle($request);
    }
}

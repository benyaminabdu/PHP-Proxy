<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Support\RequestPath;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Rewrites the request URI to an app-relative path so Slim routing works under
 * Apache subdirectory installs with mixed URL casing (e.g. /php-proxy vs /PHP-Proxy).
 */
final class NormalizeRequestPathMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $relative = RequestPath::relative($request);
        $current = rawurldecode($request->getUri()->getPath());

        if ($relative !== $current) {
            $request = $request->withUri($request->getUri()->withPath($relative));
        }

        return $handler->handle($request);
    }
}

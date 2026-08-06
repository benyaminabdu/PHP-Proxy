<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Services\ConfigStore;
use App\Support\RequestPath;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Response;

final class ConfigurationRequiredMiddleware implements MiddlewareInterface
{
    private const PUBLIC_PREFIXES = [
        '/health',
        '/setup',
    ];

    public function __construct(
        private readonly ConfigStore $configStore,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $path = RequestPath::relative($request);

        foreach (self::PUBLIC_PREFIXES as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                return $handler->handle($request);
            }
        }

        if ($path === '/') {
            return $handler->handle($request);
        }

        if (!$this->configStore->isConfigured()) {
            $setupUrl = RequestPath::basePath() . '/setup';
            $response = new Response(503);
            $payload = [
                'success' => false,
                'message' => 'Proxy is not configured. Open ' . $setupUrl . ' to enter API_KEY and BANK_BASE_URL.',
            ];
            $response->getBody()->write((string) json_encode($payload, JSON_THROW_ON_ERROR));

            return $response->withHeader('Content-Type', 'application/json');
        }

        return $handler->handle($request);
    }
}

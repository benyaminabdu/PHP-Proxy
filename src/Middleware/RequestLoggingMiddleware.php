<?php

declare(strict_types=1);

namespace App\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;

final class RequestLoggingMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly LoggerInterface $logger,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $startedAt = hrtime(true);
        $response = $handler->handle($request);
        $elapsedMs = (hrtime(true) - $startedAt) / 1_000_000;

        $serverParams = $request->getServerParams();
        $clientIp = $this->resolveClientIp($request, $serverParams);

        $this->logger->info('Request processed', [
            'timestamp' => date('c'),
            'client_ip' => $clientIp,
            'route' => $request->getUri()->getPath(),
            'method' => $request->getMethod(),
            'processing_time_ms' => round($elapsedMs, 2),
            'response_code' => $response->getStatusCode(),
        ]);

        return $response;
    }

    /**
     * @param array<string, mixed> $serverParams
     */
    private function resolveClientIp(ServerRequestInterface $request, array $serverParams): string
    {
        $forwarded = $request->getHeaderLine('X-Forwarded-For');

        if ($forwarded !== '') {
            $parts = array_map('trim', explode(',', $forwarded));

            return $parts[0] !== '' ? $parts[0] : 'unknown';
        }

        return (string) ($serverParams['REMOTE_ADDR'] ?? 'unknown');
    }
}

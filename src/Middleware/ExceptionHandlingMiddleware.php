<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Exception\UnauthorizedException;
use App\Exception\UpstreamUnreachableException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;
use Slim\Exception\HttpNotFoundException;
use Slim\Psr7\Response;
use Throwable;

final class ExceptionHandlingMiddleware implements MiddlewareInterface
{
    /**
     * @param array<string, mixed> $settings
     */
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly array $settings,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        try {
            return $handler->handle($request);
        } catch (UnauthorizedException $e) {
            return $this->jsonError(401, false, $e->getMessage());
        } catch (UpstreamUnreachableException $e) {
            return $this->jsonError(502, false, 'Unable to reach upstream server');
        } catch (HttpNotFoundException $e) {
            unset($e);

            return $this->jsonError(404, false, 'Route not found');
        } catch (Throwable $e) {
            $this->logger->error('Unhandled exception', [
                'exception' => $e::class,
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            $message = ($this->settings['app']['debug'] ?? false)
                ? $e->getMessage()
                : 'Internal server error';

            return $this->jsonError(500, false, $message);
        }
    }

    private function jsonError(int $status, bool $success, string $message): ResponseInterface
    {
        $response = new Response($status);
        $payload = [
            'success' => $success,
            'message' => $message,
        ];

        $response->getBody()->write((string) json_encode($payload, JSON_THROW_ON_ERROR));

        return $response->withHeader('Content-Type', 'application/json');
    }
}

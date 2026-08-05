<?php

declare(strict_types=1);

namespace App\Controller;

use App\Services\ForwardingServiceInterface;
use App\Services\RouteRegistry;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use RuntimeException;
use Slim\Routing\RouteContext;

final class ForwardController
{
    public function __construct(
        private readonly ForwardingServiceInterface $forwardingService,
        private readonly RouteRegistry $routeRegistry,
    ) {
    }

    /**
     * @param array<string, string> $args
     */
    public function forward(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $args = [],
    ): ResponseInterface {
        unset($response);

        $route = RouteContext::fromRequest($request)->getRoute();
        $proxyPathPattern = $route?->getPattern() ?? $request->getUri()->getPath();

        $mapped = $this->routeRegistry->findByProxyPath($proxyPathPattern);

        if ($mapped === null) {
            // Should not happen for registered routes; defensive guard.
            throw new RuntimeException('Proxy route is not registered');
        }

        return $this->forwardingService->forward(
            $request,
            $mapped['upstream'],
            $mapped['upstream_path'],
            $args,
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Holds predefined proxy routes. Clients cannot choose destination hosts.
 * Extensible for per-route rate limits, signing, or retries later.
 */
final class RouteRegistry
{
    /** @var list<array{methods: list<string>, proxy_path: string, upstream_path: string, upstream: string}> */
    private array $routes;

    /**
     * @param list<array<string, mixed>> $routes
     */
    public function __construct(array $routes)
    {
        $normalized = [];

        foreach ($routes as $route) {
            $normalized[] = [
                'methods' => array_values(array_map('strtoupper', $route['methods'] ?? [])),
                'proxy_path' => (string) $route['proxy_path'],
                'upstream_path' => (string) $route['upstream_path'],
                'upstream' => (string) ($route['upstream'] ?? 'default'),
            ];
        }

        $this->routes = $normalized;
    }

    /**
     * @return list<array{methods: list<string>, proxy_path: string, upstream_path: string, upstream: string}>
     */
    public function all(): array
    {
        return $this->routes;
    }

    /**
     * @return array{methods: list<string>, proxy_path: string, upstream_path: string, upstream: string}|null
     */
    public function findByProxyPath(string $proxyPath): ?array
    {
        foreach ($this->routes as $route) {
            if ($this->pathMatches($route['proxy_path'], $proxyPath)) {
                return $route;
            }
        }

        return null;
    }

    /**
     * Resolve upstream path, substituting Slim route placeholders (e.g. {id}).
     *
     * @param array<string, string> $routeArguments
     */
    public function resolveUpstreamPath(string $upstreamPathTemplate, array $routeArguments): string
    {
        $path = $upstreamPathTemplate;

        foreach ($routeArguments as $key => $value) {
            $path = str_replace('{' . $key . '}', rawurlencode($value), $path);
        }

        return $path;
    }

    private function pathMatches(string $pattern, string $path): bool
    {
        if ($pattern === $path) {
            return true;
        }

        $regex = preg_replace('/\{[^}]+\}/', '[^/]+', $pattern);
        $regex = '#^' . $regex . '$#';

        return (bool) preg_match($regex, $path);
    }
}

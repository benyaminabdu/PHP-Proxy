<?php

declare(strict_types=1);

namespace App\Support;

use Psr\Http\Message\ServerRequestInterface;

/**
 * Resolves the app-relative path for subdirectory installs (e.g. /php-proxy/public).
 * Uses case-insensitive matching because Windows/XAMPP URLs often differ in casing
 * from SCRIPT_NAME (php-proxy vs PHP-Proxy).
 */
final class RequestPath
{
    public static function relative(ServerRequestInterface $request): string
    {
        $path = rawurldecode($request->getUri()->getPath());
        $basePath = self::basePath();

        if ($basePath !== '' && strncasecmp($path, $basePath, strlen($basePath)) === 0) {
            $path = substr($path, strlen($basePath)) ?: '/';
        }

        // Fallback: if base strip failed (odd proxies), take the segment after /public
        if (str_contains(strtolower($path), '/public/')) {
            $pos = stripos($path, '/public/');
            if ($pos !== false) {
                $path = substr($path, $pos + strlen('/public')) ?: '/';
            }
        } elseif (preg_match('#/public$#i', $path) === 1) {
            $path = '/';
        }

        if ($path === '' || $path[0] !== '/') {
            $path = '/' . ltrim($path, '/');
        }

        if ($path !== '/' && str_ends_with($path, '/')) {
            $path = rtrim($path, '/');
        }

        return $path;
    }

    public static function basePath(): string
    {
        $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $basePath = str_replace('\\', '/', dirname($scriptName));

        if ($basePath === '/' || $basePath === '.' || $basePath === '\\') {
            return '';
        }

        return rtrim($basePath, '/');
    }
}

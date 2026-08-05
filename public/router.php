<?php

declare(strict_types=1);

/**
 * Router script for PHP's built-in web server.
 * Ensures all non-file requests are handled by Slim.
 */
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$file = __DIR__ . $uri;

if ($uri !== '/' && is_file($file)) {
    return false;
}

require __DIR__ . '/index.php';

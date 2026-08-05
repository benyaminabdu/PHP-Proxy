<?php

declare(strict_types=1);

/**
 * Predefined proxy routes.
 *
 * Clients may ONLY call these proxy paths. Destination hosts are never
 * taken from the client. To add a route, define proxy_path + upstream path.
 *
 * Future: set "upstream" to a named key from settings.upstream for
 * multi-bank support.
 */
return [
    [
        'methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'],
        'proxy_path' => '/payments',
        'upstream_path' => '/api/payments',
        'upstream' => 'default',
    ],
    [
        'methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'],
        'proxy_path' => '/refund',
        'upstream_path' => '/api/refund',
        'upstream' => 'default',
    ],
    [
        'methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'],
        'proxy_path' => '/payments/{id}',
        'upstream_path' => '/api/payments/{id}',
        'upstream' => 'default',
    ],
];

<?php

declare(strict_types=1);

namespace App\Services;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

interface ForwardingServiceInterface
{
    /**
     * Forward an inbound request to a predefined upstream path.
     *
     * @param array<string, string> $routeArguments
     */
    public function forward(
        ServerRequestInterface $request,
        string $upstreamName,
        string $upstreamPath,
        array $routeArguments = [],
    ): ResponseInterface;
}

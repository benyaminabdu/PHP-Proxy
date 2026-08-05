<?php

declare(strict_types=1);

namespace App\Services;

use InvalidArgumentException;

/**
 * Resolves named upstream configurations.
 * Designed so additional banking servers can be registered later.
 */
final class UpstreamResolver
{
    /**
     * @param array<string, array{base_url: string, timeout: float, verify_ssl: bool}> $upstreams
     */
    public function __construct(
        private readonly array $upstreams,
    ) {
    }

    /**
     * @return array{base_url: string, timeout: float, verify_ssl: bool}
     */
    public function resolve(string $name = 'default'): array
    {
        if (!isset($this->upstreams[$name])) {
            throw new InvalidArgumentException(sprintf('Unknown upstream "%s"', $name));
        }

        $upstream = $this->upstreams[$name];

        if ($upstream['base_url'] === '') {
            throw new InvalidArgumentException(sprintf('Upstream "%s" has empty base_url', $name));
        }

        return $upstream;
    }
}

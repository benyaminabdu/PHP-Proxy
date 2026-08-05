<?php

declare(strict_types=1);

namespace App\Controller;

use App\Services\ConfigStore;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Psr7\Response;

final class HealthController
{
    /**
     * @param array<string, mixed> $settings
     */
    public function __construct(
        private readonly array $settings,
        private readonly ConfigStore $configStore,
    ) {
    }

    public function health(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        unset($request);

        $payload = [
            'status' => 'ok',
            'service' => $this->settings['app']['name'] ?? 'bank-proxy',
            'version' => $this->settings['app']['version'] ?? '1.0',
            'configured' => $this->configStore->isConfigured(),
        ];

        $response = new Response(200);
        $response->getBody()->write((string) json_encode($payload, JSON_THROW_ON_ERROR));

        return $response->withHeader('Content-Type', 'application/json');
    }
}

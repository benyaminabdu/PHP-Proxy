<?php

declare(strict_types=1);

namespace App\Services;

use App\Exception\UpstreamUnreachableException;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Psr7\Request as GuzzleRequest;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use Slim\Psr7\Response;

final class ForwardingService implements ForwardingServiceInterface
{
    /** Headers that must not be forwarded outbound. */
    private const HOP_BY_HOP_HEADERS = [
        'host',
        'connection',
        'keep-alive',
        'proxy-authenticate',
        'proxy-authorization',
        'te',
        'trailers',
        'transfer-encoding',
        'upgrade',
        'content-length',
        'x-api-key',
    ];

    /** Response headers that should not be passed back to the client. */
    private const RESPONSE_SKIP_HEADERS = [
        'transfer-encoding',
        'connection',
        'keep-alive',
        'content-encoding',
        'content-length',
    ];

    public function __construct(
        private readonly ClientInterface $httpClient,
        private readonly UpstreamResolver $upstreamResolver,
        private readonly RouteRegistry $routeRegistry,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function forward(
        ServerRequestInterface $request,
        string $upstreamName,
        string $upstreamPath,
        array $routeArguments = [],
    ): ResponseInterface {
        $upstream = $this->upstreamResolver->resolve($upstreamName);
        $path = $this->routeRegistry->resolveUpstreamPath($upstreamPath, $routeArguments);
        $query = $request->getUri()->getQuery();
        $targetUrl = $upstream['base_url'] . $path . ($query !== '' ? '?' . $query : '');

        $bodyStream = $request->getBody();
        if ($bodyStream->isSeekable()) {
            $bodyStream->rewind();
        }
        $body = (string) $bodyStream;
        $headers = $this->extractOutboundHeaders($request);

        $guzzleRequest = new GuzzleRequest(
            $request->getMethod(),
            $targetUrl,
            $headers,
            $body !== '' ? $body : null,
        );

        try {
            $upstreamResponse = $this->httpClient->send($guzzleRequest, [
                'timeout' => $upstream['timeout'],
                'verify' => $upstream['verify_ssl'],
            ]);
        } catch (ConnectException $e) {
            $this->logger->error('Upstream connection failed', [
                'target' => $targetUrl,
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw new UpstreamUnreachableException(previous: $e);
        } catch (RequestException $e) {
            $this->logger->error('Upstream request error', [
                'target' => $targetUrl,
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw new UpstreamUnreachableException(previous: $e);
        } catch (GuzzleException $e) {
            $this->logger->error('Guzzle error while forwarding', [
                'target' => $targetUrl,
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw new UpstreamUnreachableException(previous: $e);
        }

        return $this->buildClientResponse($upstreamResponse);
    }

    /**
     * @return array<string, string|list<string>>
     */
    private function extractOutboundHeaders(ServerRequestInterface $request): array
    {
        $headers = [];

        foreach ($request->getHeaders() as $name => $values) {
            if (in_array(strtolower($name), self::HOP_BY_HOP_HEADERS, true)) {
                continue;
            }

            $headers[$name] = count($values) === 1 ? $values[0] : $values;
        }

        return $headers;
    }

    private function buildClientResponse(ResponseInterface $upstreamResponse): ResponseInterface
    {
        $response = new Response($upstreamResponse->getStatusCode());
        $response->getBody()->write((string) $upstreamResponse->getBody());

        foreach ($upstreamResponse->getHeaders() as $name => $values) {
            if (in_array(strtolower($name), self::RESPONSE_SKIP_HEADERS, true)) {
                continue;
            }

            $response = $response->withHeader($name, $values);
        }

        return $response;
    }
}

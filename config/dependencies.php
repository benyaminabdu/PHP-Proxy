<?php

declare(strict_types=1);

use App\Controller\HealthController;
use App\Middleware\ApiKeyMiddleware;
use App\Middleware\ExceptionHandlingMiddleware;
use App\Services\ConfigStore;
use App\Services\ForwardingService;
use App\Services\ForwardingServiceInterface;
use App\Services\RouteRegistry;
use App\Services\UpstreamResolver;
use DI\ContainerBuilder;
use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Logger;
use Monolog\Processor\UidProcessor;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

use function DI\autowire;
use function DI\get;

return function (ContainerBuilder $containerBuilder): void {
    $containerBuilder->addDefinitions([
        ConfigStore::class => function (): ConfigStore {
            return new ConfigStore(dirname(__DIR__) . '/storage/config.json');
        },

        'settings' => function (ContainerInterface $c): array {
            /** @var callable(ConfigStore): array<string, mixed> $factory */
            $factory = require __DIR__ . '/settings.php';

            return $factory($c->get(ConfigStore::class));
        },

        LoggerInterface::class => function (ContainerInterface $c): LoggerInterface {
            /** @var array<string, mixed> $settings */
            $settings = $c->get('settings');
            $logging = $settings['logging'];

            $level = match (strtolower((string) $logging['level'])) {
                'debug' => Level::Debug,
                'notice' => Level::Notice,
                'warning' => Level::Warning,
                'error' => Level::Error,
                'critical' => Level::Critical,
                'alert' => Level::Alert,
                'emergency' => Level::Emergency,
                default => Level::Info,
            };

            $logger = new Logger((string) $settings['app']['name']);
            $logger->pushProcessor(new UidProcessor());
            $logger->pushHandler(new StreamHandler((string) $logging['path'], $level));
            $logger->pushHandler(new StreamHandler('php://stdout', $level));

            return $logger;
        },

        ClientInterface::class => function (ContainerInterface $c): ClientInterface {
            /** @var array<string, mixed> $settings */
            $settings = $c->get('settings');
            $upstream = $settings['upstream']['default'];

            return new Client([
                'timeout' => $upstream['timeout'],
                'connect_timeout' => min(10.0, (float) $upstream['timeout']),
                'http_errors' => false,
                'allow_redirects' => false,
                'verify' => $upstream['verify_ssl'],
            ]);
        },

        RouteRegistry::class => function (): RouteRegistry {
            /** @var list<array<string, mixed>> $routes */
            $routes = require __DIR__ . '/routes_map.php';

            return new RouteRegistry($routes);
        },

        UpstreamResolver::class => function (ContainerInterface $c): UpstreamResolver {
            /** @var array<string, mixed> $settings */
            $settings = $c->get('settings');

            return new UpstreamResolver($settings['upstream']);
        },

        ForwardingServiceInterface::class => autowire(ForwardingService::class),

        HealthController::class => autowire()
            ->constructorParameter('settings', get('settings')),

        ApiKeyMiddleware::class => autowire()
            ->constructorParameter('settings', get('settings')),

        ExceptionHandlingMiddleware::class => autowire()
            ->constructorParameter('settings', get('settings')),
    ]);
};

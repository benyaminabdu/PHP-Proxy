<?php

declare(strict_types=1);

use App\Controller\ForwardController;
use App\Controller\HealthController;
use App\Services\RouteRegistry;
use Slim\App;

return function (App $app): void {
    $app->get('/health', [HealthController::class, 'health']);

    /** @var RouteRegistry $registry */
    $registry = $app->getContainer()->get(RouteRegistry::class);

    foreach ($registry->all() as $route) {
        $app->map(
            $route['methods'],
            $route['proxy_path'],
            [ForwardController::class, 'forward']
        )->setName($route['proxy_path']);
    }
};

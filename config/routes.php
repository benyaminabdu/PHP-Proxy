<?php

declare(strict_types=1);

use App\Controller\ForwardController;
use App\Controller\HealthController;
use App\Controller\SetupController;
use App\Services\RouteRegistry;
use Slim\App;

return function (App $app): void {
    $app->get('/', [SetupController::class, 'home']);
    $app->get('/health', [HealthController::class, 'health']);

    $app->get('/setup', [SetupController::class, 'show']);
    $app->post('/setup/login', [SetupController::class, 'login']);
    $app->post('/setup', [SetupController::class, 'save']);
    $app->post('/setup/logout', [SetupController::class, 'logout']);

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

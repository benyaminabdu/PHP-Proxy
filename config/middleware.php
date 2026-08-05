<?php

declare(strict_types=1);

use App\Middleware\ApiKeyMiddleware;
use App\Middleware\ExceptionHandlingMiddleware;
use App\Middleware\RequestLoggingMiddleware;
use Slim\App;

return function (App $app): void {
    // Slim middleware is LIFO: last added runs first (outermost).
    // Desired execution: RequestLogging → ExceptionHandling → ApiKey → Body → Routing → Route
    $app->addRoutingMiddleware();
    $app->addBodyParsingMiddleware();
    $app->add(ApiKeyMiddleware::class);
    $app->add(ExceptionHandlingMiddleware::class);
    $app->add(RequestLoggingMiddleware::class);
};

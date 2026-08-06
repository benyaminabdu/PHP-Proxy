<?php

declare(strict_types=1);

use App\Middleware\ApiKeyMiddleware;
use App\Middleware\ConfigurationRequiredMiddleware;
use App\Middleware\ExceptionHandlingMiddleware;
use App\Middleware\NormalizeRequestPathMiddleware;
use App\Middleware\RequestLoggingMiddleware;
use Slim\App;

return function (App $app): void {
    // Slim middleware is LIFO: last added runs first (outermost).
    // Desired: NormalizePath → RequestLogging → ExceptionHandling → ConfigRequired → ApiKey → Body → Routing → Route
    $app->addRoutingMiddleware();
    $app->addBodyParsingMiddleware();
    $app->add(ApiKeyMiddleware::class);
    $app->add(ConfigurationRequiredMiddleware::class);
    $app->add(ExceptionHandlingMiddleware::class);
    $app->add(RequestLoggingMiddleware::class);
    $app->add(NormalizeRequestPathMiddleware::class);
};

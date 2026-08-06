<?php

declare(strict_types=1);

use DI\ContainerBuilder;
use Slim\Factory\AppFactory;

require __DIR__ . '/../vendor/autoload.php';

$rootPath = dirname(__DIR__);

$containerBuilder = new ContainerBuilder();
$containerBuilder->useAutowiring(true);

$dependencies = require $rootPath . '/config/dependencies.php';
$dependencies($containerBuilder);

$container = $containerBuilder->build();

AppFactory::setContainer($container);
$app = AppFactory::create();

// Do not use setBasePath here — Windows/XAMPP URL casing often differs from SCRIPT_NAME.
// NormalizeRequestPathMiddleware rewrites the URI to an app-relative path instead.

$middleware = require $rootPath . '/config/middleware.php';
$middleware($app);

$routes = require $rootPath . '/config/routes.php';
$routes($app);

$app->run();

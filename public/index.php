<?php

declare(strict_types=1);

use DI\ContainerBuilder;
use Slim\Factory\AppFactory;

require __DIR__ . '/../vendor/autoload.php';

$rootPath = dirname(__DIR__);

$dotenv = Dotenv\Dotenv::createImmutable($rootPath);
$dotenv->safeLoad();

$containerBuilder = new ContainerBuilder();
$containerBuilder->useAutowiring(true);

$dependencies = require $rootPath . '/config/dependencies.php';
$dependencies($containerBuilder);

$container = $containerBuilder->build();

AppFactory::setContainer($container);
$app = AppFactory::create();

$middleware = require $rootPath . '/config/middleware.php';
$middleware($app);

$routes = require $rootPath . '/config/routes.php';
$routes($app);

$app->run();

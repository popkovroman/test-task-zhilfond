<?php

use Framework\ServiceContainer;
use Framework\Router;
use Framework\Console\CommandRunner;
use App\Services\UserService;
use App\Console\Commands\HelloCommand;

$container = new ServiceContainer();

$container->singleton(ServiceContainer::class, $container);
$container->singleton(UserService::class, UserService::class);

$router = new Router($container);
$container->singleton(Router::class, $router);

$routes = require __DIR__ . '/routes.php';
$routes($router);

$commandRunner = new CommandRunner($container);
$container->singleton(CommandRunner::class, $commandRunner);


$commandRunner->register(HelloCommand::class);

return $container;


<?php

use Framework\Router;
use Framework\Middleware\CookieMiddleware;
use Framework\Middleware\HeaderMiddleware;
use App\Controllers\UserController;

return function (Router $router) {
    $router->get('/user/{id}', [UserController::class, 'show'], [
        CookieMiddleware::class,
    ]);

    $router->post('/user/create', [UserController::class, 'create'], [
        HeaderMiddleware::class,
    ]);
};


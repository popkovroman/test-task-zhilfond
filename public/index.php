<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Framework\Router;
use Framework\Request;

$container = require __DIR__ . '/../app/bootstrap.php';

$router = $container->get(Router::class);

$request = new Request();

try {
    $response = $router->handle($request);

    if (is_string($response)) {
        echo $response;
    } elseif (is_array($response) || is_object($response)) {
        header('Content-Type: application/json');
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
    }
} catch (\Exception $e) {
    http_response_code(500);
    echo "Ошибка: " . $e->getMessage();
}


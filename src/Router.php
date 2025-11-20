<?php

namespace Framework;

use Framework\Middleware\MiddlewareStack;

class Router
{
    private array $routes = [];

    private ServiceContainer $container;

    /**
     * @param ServiceContainer $container
     */
    public function __construct(ServiceContainer $container)
    {
        $this->container = $container;
    }

    /**
     * @param string $method
     * @param string $path
     * @param callable|string $handler
     * @param array $middlewares
     */
    public function addRoute(string $method, string $path, $handler, array $middlewares = []): void
    {
        $this->routes[] = [
            'method' => strtoupper($method),
            'path' => $path,
            'handler' => $handler,
            'middlewares' => $middlewares,
        ];
    }

    /**
     * @param string $path
     * @param callable|string $handler
     * @param array $middlewares
     */
    public function get(string $path, $handler, array $middlewares = []): void
    {
        $this->addRoute('GET', $path, $handler, $middlewares);
    }

    /**
     * @param string $path
     * @param callable|string $handler
     * @param array $middlewares
     */
    public function post(string $path, $handler, array $middlewares = []): void
    {
        $this->addRoute('POST', $path, $handler, $middlewares);
    }

    /**
     * @param Request $request
     * @return mixed
     * @throws \Exception
     */
    public function handle(Request $request)
    {
        $method = $request->getMethod();
        $uri = $request->getUri();

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            if ($this->matchPath($route['path'], $uri, $request)) {
                $handler = $this->resolveHandler($route['handler']);

                $stack = new MiddlewareStack($route['middlewares'], $handler);

                return $stack->handle($request);
            }
        }

        http_response_code(404);
        throw new \Exception("Маршрут не найден: {$method} {$uri}");
    }

    /**
     * @param string $routePath
     * @param string $requestUri
     * @param Request $request
     * @return bool
     */
    private function matchPath(string $routePath, string $requestUri, Request $request): bool
    {
        if ($routePath === $requestUri) {
            return true;
        }

        $routePattern = preg_replace('/\{(\w+)\}/', '([^/]+)', $routePath);
        $routePattern = '#^' . $routePattern . '$#';

        if (preg_match($routePattern, $requestUri, $matches)) {
            array_shift($matches);
            preg_match_all('/\{(\w+)\}/', $routePath, $paramNames);
            
            foreach ($paramNames[1] as $index => $paramName) {
                if (isset($matches[$index])) {
                    $request->$paramName = $matches[$index];
                }
            }

            return true;
        }

        return false;
    }

    /**
     * Разрешить обработчик маршрута в callable
     *
     * @param callable|string|array $handler
     * @return callable
     * @throws \Exception
     */
    private function resolveHandler($handler): callable
    {
        if (is_callable($handler) && !is_string($handler) && !is_array($handler)) {
            return $handler;
        }

        if (is_array($handler) && count($handler) === 2) {
            [$controllerClass, $method] = $handler;

            if (!is_string($controllerClass) || !is_string($method)) {
                throw new \InvalidArgumentException(
                    'Обработчик должен быть массивом [ClassName, methodName]'
                );
            }

            return $this->createControllerHandler($controllerClass, $method);
        }

        if (is_string($handler) && strpos($handler, '@') !== false) {
            [$controllerClass, $method] = explode('@', $handler, 2);
            return $this->createControllerHandler($controllerClass, $method);
        }

        if (is_string($handler)) {
            $controller = $this->container->get($handler);
            if (method_exists($controller, '__invoke')) {
                return $controller;
            }
            throw new \Exception(
                "Класс {$handler} должен иметь метод __invoke или быть указан как [Class, method]"
            );
        }

        throw new \InvalidArgumentException(
            "Не могу разрешить обработчик. Ожидается callable, строка или массив [Class, method]"
        );
    }

    /**
     * Создать обработчик для метода контроллера
     *
     * @param string $controllerClass
     * @param string $method
     * @return callable
     */
    private function createControllerHandler(string $controllerClass, string $method): callable
    {
        return function (Request $request) use ($controllerClass, $method) {
            $controller = $this->container->get($controllerClass);

            if (!method_exists($controller, $method)) {
                throw new \BadMethodCallException(
                    "Метод {$method} не существует в классе {$controllerClass}"
                );
            }

            $reflection = new \ReflectionMethod($controller, $method);
            $parameters = $reflection->getParameters();
            $dependencies = [];

            foreach ($parameters as $parameter) {
                $type = $parameter->getType();

                if ($type && $type->getName() === Request::class) {
                    $dependencies[] = $request;
                }
                elseif ($type && !$type->isBuiltin()) {
                    $dependencies[] = $this->container->get($type->getName());
                }
                elseif ($parameter->isDefaultValueAvailable()) {
                    $dependencies[] = $parameter->getDefaultValue();
                }
                else {
                    throw new \Exception(
                        "Не могу разрешить параметр '{$parameter->getName()}' " .
                        "для метода {$controllerClass}::{$method}"
                    );
                }
            }

            return $reflection->invokeArgs($controller, $dependencies);
        };
    }
}

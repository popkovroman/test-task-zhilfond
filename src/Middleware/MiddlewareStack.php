<?php

namespace Framework\Middleware;

use Framework\Request;

class MiddlewareStack
{
    private $middlewares = [];
    private $finalHandler;

    /**
     * @param array $middlewares
     * @param callable $finalHandler
     */
    public function __construct(array $middlewares, callable $finalHandler)
    {
        $this->middlewares = $middlewares;
        $this->finalHandler = $finalHandler;
    }

    /**
     * Выполнить цепочку middleware
     *
     * @param Request $request
     * @param callable $next
     * @return mixed
     */
    public function handle(Request $request, callable $next)
    {
        $middlewares = $this->middlewares;
        $index = 0;

        $next = function ($request) use ($next, &$index, &$middlewares) {
            if ($index >= count($middlewares)) {
                return call_user_func($this->finalHandler, $request);
            }

            $middleware = $middlewares[$index++];

            if (is_string($middleware)) {
                $middleware = new $middleware();
            }

            if (!($middleware instanceof MiddlewareInterface)) {
                throw new \InvalidArgumentException(
                    'Middleware должен реализовывать MiddlewareInterface'
                );
            }

            return $middleware->handle($request, $next);
        };

        return $next($request);
    }
}

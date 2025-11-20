<?php

namespace Framework\Middleware;

use Framework\Request;

interface MiddlewareInterface
{
    /**
     * @param Request $request
     * @param callable $next
     * @return mixed
     */
    public function handle(Request $request, callable $next);
}




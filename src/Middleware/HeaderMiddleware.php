<?php

namespace Framework\Middleware;

use Framework\Request;

class HeaderMiddleware implements MiddlewareInterface
{
    /**
     * @param Request $request
     * @param callable $next
     * @return mixed
     */
    public function handle(Request $request, callable $next)
    {
        $userAgent = $request->header('User-Agent', 'Unknown');

        $request->userAgent = $userAgent;

        header('X-Powered-By: known');

        return $next($request);
    }
}


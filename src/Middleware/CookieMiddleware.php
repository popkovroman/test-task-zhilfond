<?php

namespace Framework\Middleware;

use Framework\Request;

class CookieMiddleware implements MiddlewareInterface
{
    /**
     * @param Request $request
     * @param callable $next
     * @return mixed
     */
    public function handle(Request $request, callable $next)
    {
        $username = $_COOKIE['username'] ?? null;

        if ($username) {
            $request->username = $username;
        } else {
            setcookie('username', 'Guest', time() + 3600, '/');
            $request->username = 'Guest';
        }

        return $next($request);
    }
}


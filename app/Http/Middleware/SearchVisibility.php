<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SearchVisibility
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        if (!$request->routeIs('landing', 'public.*', 'storefront.photo') || $request->has('theme')) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}

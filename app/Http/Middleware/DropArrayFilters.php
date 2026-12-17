<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Search, sort and filter parameters are single values. A crafted URL such as /shop?q[]=x
 * would otherwise reach the controllers and views as an array and fail with a server error,
 * so such values are dropped as if the parameter had not been sent.
 */
class DropArrayFilters
{
    private const KEYS = ['q', 'sort', 'status', 'vendor', 'category', 'min_price', 'max_price', 'page'];

    public function handle(Request $request, Closure $next): Response
    {
        foreach (self::KEYS as $key) {
            if (is_array($request->query->all()[$key] ?? null)) {
                $request->query->remove($key);
            }
        }

        return $next($request);
    }
}

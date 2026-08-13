<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Kairi only ever speaks JSON, but clients don't always say so. Without an
 * Accept header Laravel assumes a browser: an unauthenticated request would
 * try to redirect to a login page this API doesn't have, and fail with a 500
 * instead of a 401. Declaring it once here keeps every response consistent
 * no matter what the caller sends.
 */
class ForceJsonRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->headers->set('Accept', 'application/json');

        return $next($request);
    }
}

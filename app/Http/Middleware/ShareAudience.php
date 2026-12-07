<?php

namespace App\Http\Middleware;

use App\Support\Audience;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ShareAudience
{
    public function handle(Request $request, Closure $next): Response
    {
        $fromQuery = Audience::normalize($request->query('audience'));
        if ($fromQuery) {
            $request->attributes->set('audience', $fromQuery);
            cookie()->queue(cookie(Audience::COOKIE, $fromQuery, 60 * 24 * 365, '/', null, false, false, false, 'Lax'));
        }

        Audience::share();

        return $next($request);
    }
}

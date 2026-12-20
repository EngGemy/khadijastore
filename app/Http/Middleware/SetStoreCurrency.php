<?php

namespace App\Http\Middleware;

use App\Support\Currency;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetStoreCurrency
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (Currency::visitorCountry() === 'EG' && strtoupper((string) $request->cookie(Currency::COOKIE)) === Currency::LYD) {
            $response->headers->setCookie(cookie()->forget(Currency::COOKIE));
        }

        return $response;
    }
}

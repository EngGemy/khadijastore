<?php

namespace App\Http\Middleware;

use App\Models\AiCrawlerHit;
use App\Support\AiCrawlers;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class LogAiCrawler
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            if (! $request->isMethod('GET')) {
                return $response;
            }

            $path = '/'.ltrim($request->getPathInfo(), '/');
            if (AiCrawlers::shouldSkipPath($path)) {
                return $response;
            }

            $bot = AiCrawlers::detect($request->userAgent());
            if (! $bot) {
                return $response;
            }

            AiCrawlerHit::record($bot, $path === '/' ? '/' : $path, $request->userAgent(), $request->ip());
        } catch (Throwable) {
            // Never break the storefront for analytics.
        }

        return $response;
    }
}

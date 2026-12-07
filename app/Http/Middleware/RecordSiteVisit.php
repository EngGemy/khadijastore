<?php

namespace App\Http\Middleware;

use App\Support\VisitCounter;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RecordSiteVisit
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        VisitCounter::record($request);

        return $response;
    }
}

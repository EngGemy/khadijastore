<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Filament's session guard (AuthenticateSession) redirects here when a session is invalidated.
        // The app has no route named "login", so point guests at the dashboard login instead.
        $middleware->redirectGuestsTo(fn () => route('filament.admin.auth.login'));
        // Readable from JS (gender gate) without Laravel cookie encryption.
        $middleware->encryptCookies(except: [
            \App\Support\Audience::COOKIE,
            \App\Support\Currency::COOKIE,
        ]);
        $middleware->web(append: [
            \App\Http\Middleware\ShareAudience::class,
            \App\Http\Middleware\SetStoreCurrency::class,
            \App\Http\Middleware\LogAiCrawler::class,
            \App\Http\Middleware\RecordSiteVisit::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();

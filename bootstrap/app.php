<?php

use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureVulnModeEnabled;
use App\Http\Middleware\EnsureVulnSession;
use App\Http\Middleware\SecurityHeaders;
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
        $middleware->alias([
            'vuln.only' => EnsureVulnModeEnabled::class,
            'vuln.session' => EnsureVulnSession::class,
            'admin' => EnsureAdmin::class,
            'secure.headers' => SecurityHeaders::class,
        ]);

        // Middleware `auth` hanya menjaga route /secure/*. Tanpa ini Laravel
        // mencari named route `login` yang tidak ada dan menghasilkan 500.
        $middleware->redirectGuestsTo('/secure/login');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();

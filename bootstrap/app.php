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
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'auth'            => \App\Http\Middleware\Authenticate::class,
            'role'            => \App\Http\Middleware\EnsureRole::class,
            'guest'           => \Illuminate\Auth\Middleware\RedirectIfAuthenticated::class,
            'no-back-history' => \App\Http\Middleware\PreventBackHistory::class,
            'cash-registry'   => \App\Http\Middleware\EnsureCashRegistry::class,
        ]);

        // Ensure APP_URL host/port matches the browser (localhost vs 127.0.0.1 breaks sessions)
        $middleware->prependToGroup('web', \App\Http\Middleware\RedirectToCanonicalHost::class);

        // Only authenticated pages: avoid no-store on login redirect responses affecting cookie handling
        $middleware->appendToGroup('web', \App\Http\Middleware\PreventBackHistory::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();

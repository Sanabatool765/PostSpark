<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => \App\Http\Middleware\IsAdmin::class,
        ]);

        // Lets same-origin fetch() calls (e.g. the Image Generator's Alpine
        // component) authenticate to routes/api.php using the logged-in
        // session cookie instead of a separate Sanctum personal access token.
        $middleware->statefulApi();

        // Railway's edge proxy has no fixed IP range, so trust all proxies
        // for X-Forwarded-* headers. Without this, Laravel reads the scheme
        // of the internal proxy->container hop (http) instead of the
        // original client request (https), regardless of APP_URL.
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO,
        );

        // Stripe posts here without a CSRF token — signature verification in
        // StripeWebhookController is what actually authenticates the request.
        $middleware->validateCsrfTokens(except: [
            'stripe/webhook',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();

<?php

declare(strict_types=1);

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Sentry\Laravel\Integration;
use Staegi\ApiFoundation\Http\Middleware\SetLocaleFromAcceptLanguage;
use Staegi\ApiFoundation\ProblemRenderers;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // An API has no login page to redirect to: unauthenticated requests get
        // a 401 problem response instead.
        $middleware->redirectGuestsTo(fn () => null);
        $middleware->api(append: [
            SetLocaleFromAcceptLanguage::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Reports unexpected errors to Sentry once SENTRY_LARAVEL_DSN is set; without
        // a DSN nothing happens. Validation, auth and rate-limit errors are expected
        // answers and stay out of it (Laravel's dontReport).
        Integration::handles($exceptions);

        // Every expected error as RFC 9457 problem details (staegi/laravel-api-foundation).
        $exceptions->render(fn (Throwable $e) => app(ProblemRenderers::class)->render($e));
    })->create();

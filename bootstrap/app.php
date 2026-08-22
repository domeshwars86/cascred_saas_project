<?php

use App\Domains\Shared\Http\Middleware\EnsureCompanyContext;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    // Listeners live under app/Domains/<Domain>/Listeners, not Laravel's
    // default app/Listeners. Scoped to just the Listeners subfolders
    // (glob'd dynamically so future domains are picked up automatically,
    // no per-listener Event::listen() registration needed) rather than
    // the whole Domains tree - discovery matches ANY class with a
    // handle($typedArg) method, and scanning all of Domains would also
    // "discover" Actions/DTOs/middleware as listeners for whatever they
    // happen to type-hint (harmless since nothing dispatches those types
    // as events, but it's noise in `artisan event:list`, not the actual
    // intent).
    ->withEvents(discover: glob(app_path('Domains/*/Listeners')) ?: [])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'company.context' => EnsureCompanyContext::class,
        ]);

        // Laravel doesn't enable the 'api' rate limiter by default - it's
        // opt-in via this call. CLAUDE.md #38 requires API rate limiting
        // explicitly; without this, routes/api.php would have none at all.
        // 60 requests/minute per authenticated user (or IP, if
        // unauthenticated) is Laravel's built-in default for this limiter.
        $middleware->throttleApi();

        // Without this, EnsureCompanyContext runs AFTER SubstituteBindings
        // (which resolves {loan} etc. route parameters into models) since
        // our custom alias isn't part of Laravel's own default priority
        // list and so isn't repositioned by it. Route model binding for
        // any BelongsToCompany-scoped model then runs before CurrentCompany
        // is set, and the fail-closed scope returns nothing -> a real
        // loan 404s on its own show page. Caught via a manual curl
        // walkthrough against a real running server, not by the test
        // suite - the tests happened to pre-set CurrentCompany in fixture
        // setup for other reasons, which incidentally masked this.
        $middleware->prependToPriorityList(
            before: SubstituteBindings::class,
            prepend: EnsureCompanyContext::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();

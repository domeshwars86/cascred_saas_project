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
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'company.context' => EnsureCompanyContext::class,
        ]);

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

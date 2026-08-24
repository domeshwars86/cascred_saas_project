<?php

use App\Domains\Customer\Http\Middleware\EnsurePortalCompanyContext;
use App\Domains\Customer\Http\Middleware\RedirectIfPortalAuthenticated;
use App\Domains\Shared\Http\Middleware\EnsureCompanyContext;
use App\Domains\Shared\Http\Middleware\LogApiRequests;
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
            'portal.company.context' => EnsurePortalCompanyContext::class,
            'portal.guest' => RedirectIfPortalAuthenticated::class,
        ]);

        // ApplicationBuilder::withMiddleware() always calls
        // ->redirectGuestsTo(fn () => route('login')) itself before this
        // callback ever runs, for every `auth` guard check regardless of
        // which guard parameter is used - auth:customer included. Without
        // overriding it, an unauthenticated portal request gets redirected
        // to the STAFF login page instead of the portal's. The callback
        // only receives $request, not which guard failed, so this
        // branches on the request path instead (portal routes are
        // cleanly prefixed /portal/*) - the same guard-vs-staff split
        // RedirectIfPortalAuthenticated handles for the opposite
        // direction (an already-authenticated customer hitting a guest
        // page), just via Laravel's global hook instead of a dedicated
        // middleware, since there's no portal-specific "must be a guest"
        // built-in default to override here.
        $middleware->redirectGuestsTo(
            fn (Request $request) => $request->is('portal/*') ? route('portal.login') : route('login')
        );

        // Laravel doesn't enable the 'api' rate limiter by default - it's
        // opt-in via this call. CLAUDE.md #38 requires API rate limiting
        // explicitly; without this, routes/api.php would have none at all.
        // 60 requests/minute per authenticated user (or IP, if
        // unauthenticated) is Laravel's built-in default for this limiter.
        $middleware->throttleApi();

        // Completes CLAUDE.md #34's log channels (security/payment/loan
        // were wired up per-Action; this one's a middleware instead - see
        // LogApiRequests' docblock for why). Appended to the whole 'api'
        // middleware group, not added per-route in routes/api.php, so
        // every current and future API route is covered automatically
        // rather than something each new route has to remember to add.
        $middleware->api(append: [LogApiRequests::class]);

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

        // Same fix, same reasoning, for the portal's equivalent
        // middleware - PortalDashboardController::show(Loan $loan) route-
        // model-binds a BelongsToCompany-scoped model too, and would hit
        // the identical bug if EnsurePortalCompanyContext ran after
        // SubstituteBindings instead of before it.
        $middleware->prependToPriorityList(
            before: SubstituteBindings::class,
            prepend: EnsurePortalCompanyContext::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();

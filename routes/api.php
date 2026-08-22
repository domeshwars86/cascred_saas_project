<?php

use App\Domains\Auth\Http\Controllers\Api\AuthTokenController;
use App\Domains\Customer\Http\Controllers\Api\CustomerApiController;
use App\Domains\Loan\Http\Controllers\Api\LoanApiController;
use App\Domains\Payment\Http\Controllers\Api\PaymentApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| CLAUDE.md #37: versioned (/api/v1/...), API Resources (never raw
| Eloquent models), consistent structure. #38: authenticated (Sanctum
| bearer tokens - see AuthTokenController), rate-limited (the 'api'
| limiter is enabled globally in bootstrap/app.php via throttleApi();
| the token endpoint below has its own, stricter limit, brute-force
| login protection matching LoginRequest's web equivalent).
|
*/

Route::prefix('v1')->group(function () {
    Route::post('/auth/tokens', [AuthTokenController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('api.auth.tokens.store');

    Route::middleware(['auth:sanctum', 'company.context'])->group(function () {
        // Named explicitly (api.loans.*) rather than left as apiResource()'s
        // default loans.index/loans.show - those names collide with the
        // web LoanController's identically-named routes in routes/web.php.
        // Route::apiResource()->only() doesn't take a names-per-action map
        // directly, so the group is wrapped in a name prefix instead.
        Route::name('api.')->group(function () {
            Route::apiResource('loans', LoanApiController::class)->only(['index', 'show']);
            // customers.index collides with the web CustomerController's
            // route name the same way loans.index did - customers.show has
            // no web equivalent (that resource never registered 'show'),
            // but named consistently under api.* anyway rather than only
            // where a collision happens to exist today.
            Route::apiResource('customers', CustomerApiController::class)->only(['index', 'show']);

            // Nested under the owning loan, matching the web route shape
            // (loans.payments.store) rather than a flat /api/v1/payments -
            // a Payment always belongs to exactly one Loan.
            Route::get('/loans/{loan}/payments', [PaymentApiController::class, 'index'])->name('loans.payments.index');
            Route::post('/loans/{loan}/payments', [PaymentApiController::class, 'store'])->name('loans.payments.store');
        });
    });
});

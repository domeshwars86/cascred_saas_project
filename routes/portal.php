<?php

use App\Domains\Customer\Http\Controllers\Portal\PortalAuthenticatedSessionController;
use App\Domains\Customer\Http\Controllers\Portal\PortalDashboardController;
use App\Domains\Customer\Http\Controllers\Portal\PortalDocumentController;
use App\Domains\Customer\Http\Controllers\Portal\PortalNewPasswordController;
use App\Domains\Customer\Http\Controllers\Portal\PortalPasswordResetLinkController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Customer Portal Routes
|--------------------------------------------------------------------------
|
| The customer-facing half of the portal (docs/architecture.md #9) - a
| borrower's own login/dashboard, entirely separate from the staff web
| routes above: a different guard ('customer'), a different company-
| context middleware (portal.company.context, not company.context), and
| no RBAC/permissions at all - just ownership.
|
*/

Route::prefix('portal')->name('portal.')->group(function () {
    Route::middleware('portal.guest')->group(function () {
        Route::get('/login', [PortalAuthenticatedSessionController::class, 'create'])->name('login');
        Route::post('/login', [PortalAuthenticatedSessionController::class, 'store']);

        Route::get('/forgot-password', [PortalPasswordResetLinkController::class, 'create'])->name('password.request');
        Route::post('/forgot-password', [PortalPasswordResetLinkController::class, 'store'])->name('password.email');

        Route::get('/reset-password/{token}', [PortalNewPasswordController::class, 'create'])->name('password.reset');
        Route::post('/reset-password', [PortalNewPasswordController::class, 'store'])->name('password.update');
    });

    Route::middleware(['auth:customer', 'portal.company.context'])->group(function () {
        Route::post('/logout', [PortalAuthenticatedSessionController::class, 'destroy'])->name('logout');

        Route::get('/dashboard', [PortalDashboardController::class, 'index'])->name('dashboard');
        Route::get('/loans/{loan}', [PortalDashboardController::class, 'show'])->name('loans.show');

        Route::get('/documents', [PortalDocumentController::class, 'index'])->name('documents.index');
        Route::post('/documents', [PortalDocumentController::class, 'store'])->name('documents.store');
        Route::get('/documents/{document}/download', [PortalDocumentController::class, 'download'])->name('documents.download');
    });
});

<?php

use App\Domains\Auth\Http\Controllers\ProfileController;
use App\Domains\Branch\Http\Controllers\BranchController;
use App\Domains\Customer\Http\Controllers\CustomerController;
use App\Domains\Customer\Http\Controllers\CustomerPortalAccessController;
use App\Domains\Dashboard\Http\Controllers\DashboardController;
use App\Domains\Document\Http\Controllers\DocumentController;
use App\Domains\Employee\Http\Controllers\EmployeeController;
use App\Domains\Loan\Http\Controllers\LoanController;
use App\Domains\Notification\Http\Controllers\NotificationController;
use App\Domains\Payment\Http\Controllers\PaymentController;
use App\Domains\Report\Http\Controllers\ReportController;
use App\Domains\Settings\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified', 'company.context'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/company/pending', function () {
        return view('company.pending');
    })->name('company.pending');

    // User-scoped, not company-scoped - no company.context needed, and a
    // user stuck on the company-pending page can still check an (empty)
    // inbox rather than the route simply not existing for them.
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
});

Route::middleware(['auth', 'verified', 'company.context'])->group(function () {
    Route::resource('loans', LoanController::class)->only(['index', 'create', 'store', 'show']);
    Route::post('/loans/{loan}/approve', [LoanController::class, 'approve'])->name('loans.approve');
    Route::post('/loans/{loan}/reject', [LoanController::class, 'reject'])->name('loans.reject');
    Route::post('/loans/{loan}/disburse', [LoanController::class, 'disburse'])->name('loans.disburse');
    Route::post('/loans/{loan}/payments', [PaymentController::class, 'store'])->name('loans.payments.store');

    Route::resource('branches', BranchController::class)->only(['index', 'create', 'store', 'edit', 'update']);
    Route::resource('employees', EmployeeController::class)->only(['index', 'create', 'store', 'edit', 'update']);
    Route::resource('customers', CustomerController::class)->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);
    Route::post('/customers/{customer}/portal-access', [CustomerPortalAccessController::class, 'store'])->name('customers.portal-access.store');
    Route::resource('customers.documents', DocumentController::class)->only(['index', 'store']);
    Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
    Route::delete('/documents/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');

    Route::get('/reports/loans', [ReportController::class, 'loans'])->name('reports.loans');
    Route::get('/reports/loans/export', [ReportController::class, 'exportLoans'])->name('reports.loans.export');

    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
});

require __DIR__.'/auth.php';
require __DIR__.'/portal.php';

<?php

namespace App\Domains\Customer\Http\Middleware;

use App\Domains\Shared\Services\CurrentCompany;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * The 'customer' guard's equivalent of EnsureCompanyContext - resolves
 * the authenticated CustomerAccount's company into CurrentCompany, so
 * BelongsToCompany-scoped models (Loan, EmiInstallment, Payment, ...)
 * work identically for a portal request as they do for a staff one.
 * Without this, every company-scoped query a portal controller makes
 * would hit BelongsToCompany's fail-closed CompanyScope and return zero
 * rows - a customer session and a staff session are never the same
 * authentication context (CustomerAccount's docblock), so the staff
 * middleware, which reads Auth::user() off the default 'web' guard,
 * never runs for portal routes at all.
 *
 * Does NOT touch spatie/laravel-permission's team id the way the staff
 * middleware does - customers have no roles/permissions, only ownership
 * checks (see PortalDashboardController), so there is nothing to scope
 * there.
 */
class EnsurePortalCompanyContext
{
    public function handle(Request $request, Closure $next): Response
    {
        app(CurrentCompany::class)->set(Auth::guard('customer')->user()->company);

        return $next($request);
    }
}

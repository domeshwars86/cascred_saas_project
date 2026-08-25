<?php

namespace App\Domains\Customer\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Laravel's built-in guest middleware (Illuminate\Auth\Middleware\
 * RedirectIfAuthenticated) always redirects to route('dashboard') - the
 * staff dashboard - regardless of which guard actually matched. Using
 * guest:customer on the portal's login/forgot-password/reset-password
 * pages would send an already-logged-in customer to a staff page they
 * have no access to at all. This is the portal-specific equivalent,
 * redirecting to portal.dashboard instead.
 */
class RedirectIfPortalAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::guard('customer')->check()) {
            return redirect()->route('portal.dashboard');
        }

        return $next($request);
    }
}

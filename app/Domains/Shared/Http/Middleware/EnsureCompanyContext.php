<?php

namespace App\Domains\Shared\Http\Middleware;

use App\Domains\Shared\Services\CurrentCompany;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the authenticated user's Company into the CurrentCompany service
 * for the duration of the request. Must run after `auth` - only apply to
 * routes that actually touch company-scoped data, not globally (login,
 * register, logout, and profile management all work with no company).
 *
 * Users with no company_id yet (e.g. a fresh public self-registration) are
 * redirected to a pending-assignment notice rather than let through with no
 * company context.
 */
class EnsureCompanyContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (! $user->company_id) {
            return redirect()->route('company.pending');
        }

        app(CurrentCompany::class)->set($user->company);

        return $next($request);
    }
}

<?php

namespace App\Domains\Shared\Http\Middleware;

use App\Domains\Shared\Services\CurrentCompany;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the authenticated user's Company into the CurrentCompany service
 * for the duration of the request. Must run after `auth` - only apply to
 * routes that actually touch company-scoped data, not globally (login,
 * register, logout, and profile management all work with no company).
 *
 * Also sets spatie/laravel-permission's team id (via PermissionRegistrar -
 * the package never binds its PermissionsTeamResolver interface in the
 * container, it's only used internally) to the same company, so role/
 * permission checks (via $user->can(...)) are scoped identically to every
 * other tenant-aware query. Kept in this one middleware rather than two,
 * so "resolve the current company" stays a single, centralized step.
 *
 * Users with no company_id yet (e.g. a fresh public self-registration) are
 * redirected to a pending-assignment notice rather than let through with no
 * company context - or, for an API request (routes/api.php), given a JSON
 * 403 instead, since redirecting an API client to an HTML page is wrong in
 * the same way rendering an HTML error page for an API exception would be
 * (bootstrap/app.php's shouldRenderJsonWhen already draws that same
 * api/* -> JSON line for uncaught exceptions; this is the equivalent for a
 * deliberate response this middleware returns itself).
 */
class EnsureCompanyContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (! $user->company_id) {
            if ($request->is('api/*')) {
                return response()->json([
                    'message' => 'This account is not yet linked to a company.',
                ], 403);
            }

            return redirect()->route('company.pending');
        }

        app(CurrentCompany::class)->set($user->company);
        app(PermissionRegistrar::class)->setPermissionsTeamId($user->company_id);

        return $next($request);
    }
}

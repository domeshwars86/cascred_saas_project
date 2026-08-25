<?php

namespace App\Domains\Shared\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

/**
 * Placeholder recipient-selection for loan/payment lifecycle
 * notifications: every Admin-role user in the company. There is no
 * loan-officer/employee-assignment concept yet (which loan belongs to
 * which staff member), so "notify the company's admins" is the most
 * defensible default for this first notification slice - not a
 * permanent design. Centralized here so all four listeners
 * (LoanApproved/Rejected/Disbursed, PaymentReceived) share one
 * definition rather than repeating the same query four times.
 */
class CompanyAdminRecipients
{
    /**
     * @return Collection<int, User>
     */
    public function forCompany(int $companyId): Collection
    {
        // Looked up explicitly by $companyId rather than Spatie's role()
        // scope (User::role('Admin')), which - with teams enabled - scopes
        // by whatever PermissionRegistrar::setPermissionsTeamId() was last
        // called with GLOBALLY, not by this method's own $companyId
        // parameter (see HasRoles::roles(), which filters by
        // getPermissionsTeamId() regardless of which model the relation is
        // queried on). That ambient global state is only guaranteed correct
        // inside an HTTP request that has already gone through
        // EnsureCompanyContext - calling this from an Action invoked
        // directly (a test driving DisburseLoanAction before any request
        // has run, a future console command touching multiple companies in
        // one process) can have a stale or wrong team id and either finds
        // the wrong company's admins or throws RoleDoesNotExist for a
        // company that actually has an Admin role, just not one visible
        // under whatever team id happened to be set. Querying model_has_roles
        // directly via an explicit role_id avoids that ambient dependency
        // entirely.
        $adminRole = Role::where('name', 'Admin')->where('guard_name', 'web')->where('company_id', $companyId)->first();

        if ($adminRole === null) {
            return collect();
        }

        $adminUserIds = DB::table(config('permission.table_names.model_has_roles'))
            ->where('role_id', $adminRole->id)
            ->where('model_type', User::class)
            ->pluck(config('permission.column_names.model_morph_key'));

        return User::whereIn('id', $adminUserIds)->get();
    }
}

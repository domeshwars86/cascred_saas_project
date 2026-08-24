<?php

namespace App\Domains\Company\Actions;

use App\Domains\Company\Models\Company;
use App\Enums\Permission as PermissionEnum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Provisions the starter Roles for a newly created Company, scoped to that
 * Company via spatie/laravel-permission's teams feature (company_id). Not
 * called automatically yet - there is no Company-creation flow/UI to call
 * it from until the Company domain itself is built. Exists now so that
 * flow has a ready, tested action to call rather than inventing role
 * provisioning logic later.
 *
 * Every Company gets its own "Admin" and "Branch Manager" role rows -
 * roles are company-scoped by design, so two companies each having a role
 * named "Admin" does not mean either can act on the other's data.
 */
class SeedDefaultRolesForCompanyAction
{
    public function handle(Company $company): void
    {
        $admin = Role::create([
            'name' => 'Admin',
            'guard_name' => 'web',
            'company_id' => $company->id,
        ]);
        $admin->syncPermissions(Permission::all());

        $branchManager = Role::create([
            'name' => 'Branch Manager',
            'guard_name' => 'web',
            'company_id' => $company->id,
        ]);
        $branchManager->syncPermissions([
            PermissionEnum::CustomerCreate->value,
            PermissionEnum::CustomerUpdate->value,
            PermissionEnum::CustomerPortalManage->value,
            PermissionEnum::LoanApprove->value,
            PermissionEnum::LoanReject->value,
            PermissionEnum::LoanDisburse->value,
            PermissionEnum::DocumentUpload->value,
            PermissionEnum::DocumentView->value,
            PermissionEnum::ReportView->value,
        ]);
    }
}

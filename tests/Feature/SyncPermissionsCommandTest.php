<?php

namespace Tests\Feature;

use App\Domains\Company\Actions\SeedDefaultRolesForCompanyAction;
use App\Domains\Company\Models\Company;
use App\Enums\Permission as PermissionEnum;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SyncPermissionsCommandTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Seeds every current Permission enum case EXCEPT one, so
     * SeedDefaultRolesForCompanyAction's Permission::all() sync (correctly)
     * cannot include a permission that doesn't exist as a row yet -
     * exactly the real sequence: the enum case is added in code, but the
     * row isn't created until PermissionSeeder actually runs again.
     */
    private function seedAllPermissionsExcept(PermissionEnum $excluded): void
    {
        foreach (PermissionEnum::cases() as $permission) {
            if ($permission === $excluded) {
                continue;
            }

            Permission::firstOrCreate(['name' => $permission->value, 'guard_name' => 'web']);
        }
    }

    public function test_it_backfills_a_permission_added_after_a_companys_admin_role_already_existed(): void
    {
        $this->seedAllPermissionsExcept(PermissionEnum::BranchCreate);

        $company = Company::factory()->create();
        app(SeedDefaultRolesForCompanyAction::class)->handle($company);

        // hasPermissionTo() throws (rather than returning false) when the
        // named permission doesn't exist as a row at all - same Spatie
        // behavior CompanyAdminRecipients had to work around earlier -
        // so the "before" state is checked directly against the DB
        // instead of through that method.
        $this->assertDatabaseMissing('permissions', ['name' => PermissionEnum::BranchCreate->value]);

        $this->artisan('permissions:sync')->assertSuccessful();

        $adminRole = Role::where('company_id', $company->id)->where('name', 'Admin')->first();
        $this->assertTrue($adminRole->hasPermissionTo(PermissionEnum::BranchCreate->value, 'web'));
    }

    public function test_it_does_not_touch_non_admin_roles(): void
    {
        $this->seedAllPermissionsExcept(PermissionEnum::BranchCreate);

        $company = Company::factory()->create();
        app(SeedDefaultRolesForCompanyAction::class)->handle($company);
        $branchManager = Role::where('company_id', $company->id)->where('name', 'Branch Manager')->first();

        $this->artisan('permissions:sync')->assertSuccessful();

        $branchManager->refresh();
        $this->assertFalse($branchManager->hasPermissionTo(PermissionEnum::BranchCreate->value, 'web'));
    }

    public function test_it_is_safe_to_run_when_a_company_has_no_admin_role(): void
    {
        Company::factory()->create(); // no roles seeded at all

        $this->artisan('permissions:sync')->assertSuccessful();
    }
}

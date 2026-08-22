<?php

namespace Tests\Feature;

use App\Domains\Company\Actions\SeedDefaultRolesForCompanyAction;
use App\Domains\Company\Models\Company;
use App\Enums\Permission as PermissionEnum;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class RbacIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
    }

    public function test_seeding_default_roles_creates_company_scoped_roles(): void
    {
        $company = Company::factory()->create();

        app(SeedDefaultRolesForCompanyAction::class)->handle($company);

        $this->assertDatabaseHas('roles', ['name' => 'Admin', 'company_id' => $company->id]);
        $this->assertDatabaseHas('roles', ['name' => 'Branch Manager', 'company_id' => $company->id]);
    }

    public function test_a_user_can_perform_an_action_their_role_permits_within_their_company(): void
    {
        $company = Company::factory()->create();
        app(SeedDefaultRolesForCompanyAction::class)->handle($company);

        $user = User::factory()->create(['company_id' => $company->id]);

        app(PermissionRegistrar::class)->setPermissionsTeamId($company->id);
        $user->assignRole('Branch Manager');

        $this->assertTrue($user->can(PermissionEnum::LoanApprove->value));
        $this->assertFalse($user->can(PermissionEnum::BackupRestore->value));
    }

    public function test_the_same_role_name_in_a_different_company_grants_no_access(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();
        app(SeedDefaultRolesForCompanyAction::class)->handle($companyA);
        app(SeedDefaultRolesForCompanyAction::class)->handle($companyB);

        $user = User::factory()->create(['company_id' => $companyA->id]);

        // Assign "Admin" while the team context is Company A.
        app(PermissionRegistrar::class)->setPermissionsTeamId($companyA->id);
        $user->assignRole('Admin');
        $this->assertTrue($user->can(PermissionEnum::BackupRestore->value));

        // Switching the team context to Company B - a role with the exact
        // same name ("Admin") exists there too, but this user was never
        // assigned it under Company B's context. This is the actual point
        // of using teams: identical role names across companies do not
        // share assignments.
        //
        // unsetRelation forces a fresh query under the new team context:
        // hasRole()/can() use loadMissing(), which would otherwise reuse
        // the roles collection already cached on this instance from the
        // check above. A real request never has this problem - it always
        // gets a fresh model instance - so this only matters because the
        // test reuses one $user object to simulate two requests.
        $user->unsetRelation('roles')->unsetRelation('permissions');
        app(PermissionRegistrar::class)->setPermissionsTeamId($companyB->id);
        $this->assertFalse($user->can(PermissionEnum::BackupRestore->value));
        $this->assertFalse($user->hasRole('Admin'));
    }
}

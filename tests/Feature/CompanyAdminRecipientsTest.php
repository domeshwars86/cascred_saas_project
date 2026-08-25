<?php

namespace Tests\Feature;

use App\Domains\Company\Actions\SeedDefaultRolesForCompanyAction;
use App\Domains\Company\Models\Company;
use App\Domains\Shared\Services\CompanyAdminRecipients;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Regression coverage for a real bug found while building the Payment
 * API: forCompany($companyId) used to rely on Spatie's team-scoped
 * role() helper, which - with teams enabled - filters by whatever
 * PermissionRegistrar::setPermissionsTeamId() was last called with
 * GLOBALLY, not by this method's own $companyId argument (see
 * HasRoles::roles() in spatie/laravel-permission - it filters by
 * getPermissionsTeamId() regardless of which model the relation is
 * queried through). That's only guaranteed to match $companyId inside an
 * HTTP request that already went through EnsureCompanyContext; calling
 * this from an Action invoked directly - exactly what
 * DisburseLoanAction's notification listener does - could throw
 * RoleDoesNotExist for a company that has a perfectly good Admin role,
 * just not one visible under whatever team id happened to be ambient.
 * Every test here deliberately leaves the ambient team id wrong or unset
 * to prove the method no longer depends on it.
 */
class CompanyAdminRecipientsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
    }

    public function test_it_finds_a_companys_admins_even_when_the_ambient_team_id_points_at_a_different_company(): void
    {
        $company = Company::factory()->create();
        app(SeedDefaultRolesForCompanyAction::class)->handle($company);
        $admin = User::factory()->create(['company_id' => $company->id]);
        app(PermissionRegistrar::class)->setPermissionsTeamId($company->id);
        $admin->assignRole('Admin');

        // Simulates the real bug scenario: some unrelated company's team id
        // is ambient by the time forCompany() runs, e.g. because this is
        // called from an Action invoked directly rather than through a
        // request that just resolved EnsureCompanyContext for $company.
        $otherCompany = Company::factory()->create();
        app(PermissionRegistrar::class)->setPermissionsTeamId($otherCompany->id);

        $recipients = app(CompanyAdminRecipients::class)->forCompany($company->id);

        $this->assertTrue($recipients->contains($admin));
    }

    public function test_it_finds_a_companys_admins_when_the_ambient_team_id_was_never_set_at_all(): void
    {
        $company = Company::factory()->create();
        app(SeedDefaultRolesForCompanyAction::class)->handle($company);
        $admin = User::factory()->create(['company_id' => $company->id]);
        app(PermissionRegistrar::class)->setPermissionsTeamId($company->id);
        $admin->assignRole('Admin');

        // Forgets the team id entirely, rather than pointing it at a wrong
        // company - the other failure mode the old implementation hit.
        app(PermissionRegistrar::class)->setPermissionsTeamId(null);

        $recipients = app(CompanyAdminRecipients::class)->forCompany($company->id);

        $this->assertTrue($recipients->contains($admin));
    }

    public function test_it_returns_an_empty_collection_for_a_company_with_no_admin_role_yet(): void
    {
        $company = Company::factory()->create(); // no roles seeded at all

        $recipients = app(CompanyAdminRecipients::class)->forCompany($company->id);

        $this->assertTrue($recipients->isEmpty());
    }

    public function test_it_never_returns_another_companys_admins(): void
    {
        $company = Company::factory()->create();
        app(SeedDefaultRolesForCompanyAction::class)->handle($company);
        $admin = User::factory()->create(['company_id' => $company->id]);
        app(PermissionRegistrar::class)->setPermissionsTeamId($company->id);
        $admin->assignRole('Admin');

        $otherCompany = Company::factory()->create();
        app(SeedDefaultRolesForCompanyAction::class)->handle($otherCompany);
        $otherAdmin = User::factory()->create(['company_id' => $otherCompany->id]);
        app(PermissionRegistrar::class)->setPermissionsTeamId($otherCompany->id);
        $otherAdmin->assignRole('Admin');

        $recipients = app(CompanyAdminRecipients::class)->forCompany($company->id);

        $this->assertTrue($recipients->contains($admin));
        $this->assertFalse($recipients->contains($otherAdmin));
    }
}

<?php

namespace Tests\Feature;

use App\Domains\Branch\Models\Branch;
use App\Domains\Company\Actions\SeedDefaultRolesForCompanyAction;
use App\Domains\Company\Models\Company;
use App\Domains\Shared\Services\CurrentCompany;
use App\Enums\BranchStatus;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class BranchWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
    }

    private function adminInCompany(Company $company): User
    {
        app(SeedDefaultRolesForCompanyAction::class)->handle($company);
        $user = User::factory()->create(['company_id' => $company->id]);

        app(PermissionRegistrar::class)->setPermissionsTeamId($company->id);
        $user->assignRole('Admin');

        return $user;
    }

    public function test_a_user_with_permission_can_create_a_branch(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);

        $response = $this->actingAs($user)->post(route('branches.store'), ['name' => 'Main Branch']);

        $response->assertRedirect(route('branches.index'));
        $this->assertDatabaseHas('branches', [
            'company_id' => $company->id,
            'name' => 'Main Branch',
            'slug' => 'main-branch',
        ]);
    }

    public function test_a_user_without_permission_cannot_create_a_branch(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]); // no role

        $response = $this->actingAs($user)->post(route('branches.store'), ['name' => 'Main Branch']);

        $response->assertForbidden();
        $this->assertSame(0, Branch::count());
    }

    public function test_duplicate_branch_names_in_the_same_company_get_a_unique_slug(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);

        $this->actingAs($user)->post(route('branches.store'), ['name' => 'Main Branch']);
        $this->actingAs($user)->post(route('branches.store'), ['name' => 'Main Branch']);

        $this->assertDatabaseHas('branches', ['slug' => 'main-branch']);
        $this->assertDatabaseHas('branches', ['slug' => 'main-branch-2']);
    }

    public function test_a_user_with_permission_can_update_a_branch(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $branch = Branch::factory()->for($company)->create(['name' => 'Old Name']);

        $response = $this->actingAs($user)->put(route('branches.update', $branch), [
            'name' => 'New Name',
            'status' => BranchStatus::Suspended->value,
        ]);

        $response->assertRedirect(route('branches.index'));
        $branch->refresh();
        $this->assertSame('New Name', $branch->name);
        $this->assertSame(BranchStatus::Suspended, $branch->status);
    }

    public function test_a_user_from_another_company_cannot_update_this_branch(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $branch = Branch::factory()->for($company)->create(['name' => 'Original Name']);

        $otherCompany = Company::factory()->create();
        $userFromOtherCompany = $this->adminInCompany($otherCompany);

        $response = $this->actingAs($userFromOtherCompany)->put(route('branches.update', $branch), [
            'name' => 'Hijacked',
            'status' => BranchStatus::Active->value,
        ]);

        // 404, not 403 - same reasoning as the Loan/Payment cross-company
        // tests: the branch never resolves via route-model-binding under
        // the wrong company's scope, so the request never reaches the
        // Policy at all.
        $response->assertNotFound();
        $this->assertSame('Original Name', $branch->fresh()->name);
    }

    public function test_index_create_and_edit_views_render_successfully(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $branch = Branch::factory()->for($company)->create();

        $this->actingAs($user)->get(route('branches.index'))->assertOk();
        $this->actingAs($user)->get(route('branches.create'))->assertOk();
        $this->actingAs($user)->get(route('branches.edit', $branch))->assertOk();
    }

    public function test_branches_are_scoped_to_the_current_company_in_the_list(): void
    {
        $companyA = Company::factory()->create();
        app(CurrentCompany::class)->set($companyA);
        Branch::factory()->for($companyA)->create();
        $userA = $this->adminInCompany($companyA);

        $companyB = Company::factory()->create();
        app(CurrentCompany::class)->set($companyB);
        Branch::factory()->for($companyB)->create();
        Branch::factory()->for($companyB)->create();

        $response = $this->actingAs($userA)->get(route('branches.index'));

        $response->assertOk();
        $response->assertViewHas('branches', fn ($branches) => $branches->total() === 1);
    }
}

<?php

namespace Tests\Feature;

use App\Domains\Branch\Models\Branch;
use App\Domains\Company\Actions\SeedDefaultRolesForCompanyAction;
use App\Domains\Company\Models\Company;
use App\Domains\Customer\Models\Customer;
use App\Domains\Shared\Services\CurrentCompany;
use App\Enums\CustomerStatus;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class CustomerWorkflowTest extends TestCase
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

    public function test_a_user_with_permission_can_create_a_customer(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $branch = Branch::factory()->for($company)->create();

        $response = $this->actingAs($user)->post(route('customers.store'), [
            'name' => 'Ramesh Kumar',
            'phone' => '9876543210',
            'branch_id' => $branch->id,
        ]);

        $response->assertRedirect(route('customers.index'));
        $this->assertDatabaseHas('customers', [
            'company_id' => $company->id,
            'name' => 'Ramesh Kumar',
            'phone' => '9876543210',
        ]);
    }

    public function test_a_user_without_permission_cannot_create_a_customer(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]); // no role
        app(CurrentCompany::class)->set($company);
        $branch = Branch::factory()->for($company)->create();

        $response = $this->actingAs($user)->post(route('customers.store'), [
            'name' => 'Ramesh Kumar',
            'phone' => '9876543210',
            'branch_id' => $branch->id,
        ]);

        $response->assertForbidden();
        $this->assertSame(0, Customer::count());
    }

    public function test_phone_must_be_unique_within_the_company(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $branch = Branch::factory()->for($company)->create();
        Customer::factory()->for($company)->create(['branch_id' => $branch->id, 'phone' => '9876543210']);

        $response = $this->actingAs($user)->post(route('customers.store'), [
            'name' => 'Someone Else',
            'phone' => '9876543210',
            'branch_id' => $branch->id,
        ]);

        $response->assertSessionHasErrors('phone');
    }

    public function test_a_customer_cannot_be_created_against_a_branch_from_another_company(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);

        $otherCompany = Company::factory()->create();
        $foreignBranch = Branch::factory()->for($otherCompany)->create();

        $response = $this->actingAs($user)->post(route('customers.store'), [
            'name' => 'Ramesh Kumar',
            'phone' => '9876543210',
            'branch_id' => $foreignBranch->id,
        ]);

        $response->assertSessionHasErrors('branch_id');
        $this->assertSame(0, Customer::count());
    }

    public function test_a_user_with_permission_can_update_a_customer(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $branch = Branch::factory()->for($company)->create();
        $customer = Customer::factory()->for($company)->create(['branch_id' => $branch->id, 'name' => 'Old Name']);

        $response = $this->actingAs($user)->put(route('customers.update', $customer), [
            'name' => 'New Name',
            'phone' => $customer->phone,
            'branch_id' => $branch->id,
            'status' => CustomerStatus::Inactive->value,
        ]);

        $response->assertRedirect(route('customers.index'));
        $customer->refresh();
        $this->assertSame('New Name', $customer->name);
        $this->assertSame(CustomerStatus::Inactive, $customer->status);
    }

    public function test_updating_a_customers_own_phone_to_itself_is_allowed(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $branch = Branch::factory()->for($company)->create();
        $customer = Customer::factory()->for($company)->create(['branch_id' => $branch->id, 'phone' => '9876543210']);

        $response = $this->actingAs($user)->put(route('customers.update', $customer), [
            'name' => $customer->name,
            'phone' => '9876543210',
            'branch_id' => $branch->id,
            'status' => CustomerStatus::Active->value,
        ]);

        $response->assertRedirect(route('customers.index'));
        $response->assertSessionDoesntHaveErrors();
    }

    public function test_a_user_from_another_company_cannot_update_this_customer(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $branch = Branch::factory()->for($company)->create();
        $customer = Customer::factory()->for($company)->create(['branch_id' => $branch->id]);

        $otherCompany = Company::factory()->create();
        $userFromOtherCompany = $this->adminInCompany($otherCompany);

        $response = $this->actingAs($userFromOtherCompany)->put(route('customers.update', $customer), [
            'name' => 'Hijacked',
            'phone' => $customer->phone,
            'branch_id' => $branch->id,
            'status' => CustomerStatus::Active->value,
        ]);

        $response->assertNotFound();
    }

    public function test_a_user_with_permission_can_delete_a_customer(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $branch = Branch::factory()->for($company)->create();
        $customer = Customer::factory()->for($company)->create(['branch_id' => $branch->id]);

        $response = $this->actingAs($user)->delete(route('customers.destroy', $customer));

        $response->assertRedirect(route('customers.index'));
        $this->assertSoftDeleted($customer);
    }

    public function test_a_user_without_delete_permission_cannot_delete_a_customer(): void
    {
        $company = Company::factory()->create();
        app(SeedDefaultRolesForCompanyAction::class)->handle($company);
        $user = User::factory()->create(['company_id' => $company->id]);
        app(PermissionRegistrar::class)->setPermissionsTeamId($company->id);
        $user->assignRole('Branch Manager'); // has update, not delete

        app(CurrentCompany::class)->set($company);
        $branch = Branch::factory()->for($company)->create();
        $customer = Customer::factory()->for($company)->create(['branch_id' => $branch->id]);

        $response = $this->actingAs($user)->delete(route('customers.destroy', $customer));

        $response->assertForbidden();
        $this->assertNotSoftDeleted($customer);
    }

    public function test_index_create_and_edit_views_render_successfully(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $branch = Branch::factory()->for($company)->create();
        $customer = Customer::factory()->for($company)->create(['branch_id' => $branch->id]);

        $this->actingAs($user)->get(route('customers.index'))->assertOk();
        $this->actingAs($user)->get(route('customers.create'))->assertOk();
        $this->actingAs($user)->get(route('customers.edit', $customer))->assertOk();
    }
}

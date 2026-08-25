<?php

namespace Tests\Feature;

use App\Domains\Branch\Models\Branch;
use App\Domains\Company\Actions\SeedDefaultRolesForCompanyAction;
use App\Domains\Company\Models\Company;
use App\Domains\Customer\Models\Customer;
use App\Domains\Customer\Models\CustomerAccount;
use App\Domains\Customer\Notifications\CustomerAccountResetPassword;
use App\Domains\Shared\Services\CurrentCompany;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Staff-side provisioning of a customer's own login
 * (EnableCustomerPortalAccessAction) - not the portal itself (login/
 * dashboard views), which is the next step. Covers: authorization,
 * staff can't double-provision, tenant isolation, and that a
 * password-reset notification actually goes out on the right
 * ('customer_accounts') broker.
 */
class CustomerPortalAccessTest extends TestCase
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

    private function customerFor(Company $company): Customer
    {
        $branch = Branch::factory()->for($company)->create();

        return Customer::factory()->for($company)->create(['branch_id' => $branch->id]);
    }

    public function test_a_user_with_permission_can_enable_portal_access(): void
    {
        Notification::fake();

        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $customer = $this->customerFor($company);

        $response = $this->actingAs($user)->post(route('customers.portal-access.store', $customer), [
            'email' => 'borrower@example.com',
        ]);

        $response->assertRedirect(route('customers.edit', $customer));
        $this->assertDatabaseHas('customer_accounts', [
            'customer_id' => $customer->id,
            'company_id' => $company->id,
            'email' => 'borrower@example.com',
        ]);

        $account = CustomerAccount::where('customer_id', $customer->id)->first();
        Notification::assertSentTo($account, CustomerAccountResetPassword::class);
    }

    public function test_a_user_without_permission_cannot_enable_portal_access(): void
    {
        $company = Company::factory()->create();
        app(SeedDefaultRolesForCompanyAction::class)->handle($company);
        $user = User::factory()->create(['company_id' => $company->id]); // no role
        app(CurrentCompany::class)->set($company);
        $customer = $this->customerFor($company);

        $response = $this->actingAs($user)->post(route('customers.portal-access.store', $customer), [
            'email' => 'borrower@example.com',
        ]);

        $response->assertForbidden();
        $this->assertSame(0, CustomerAccount::count());
    }

    public function test_a_customer_cannot_be_provisioned_twice(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $customer = $this->customerFor($company);
        CustomerAccount::factory()->create(['customer_id' => $customer->id, 'company_id' => $company->id]);

        $response = $this->actingAs($user)->post(route('customers.portal-access.store', $customer), [
            'email' => 'second-attempt@example.com',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertSame(1, CustomerAccount::where('customer_id', $customer->id)->count());
    }

    public function test_the_email_must_be_globally_unique_across_customer_accounts(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $existing = $this->customerFor($company);
        CustomerAccount::factory()->create([
            'customer_id' => $existing->id,
            'company_id' => $company->id,
            'email' => 'taken@example.com',
        ]);
        $newCustomer = $this->customerFor($company);

        $response = $this->actingAs($user)->post(route('customers.portal-access.store', $newCustomer), [
            'email' => 'taken@example.com',
        ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_portal_access_cannot_be_granted_for_another_companys_customer(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);

        $otherCompany = Company::factory()->create();
        $foreignCustomer = $this->customerFor($otherCompany);

        $response = $this->actingAs($user)->post(route('customers.portal-access.store', $foreignCustomer), [
            'email' => 'borrower@example.com',
        ]);

        $response->assertNotFound();
        $this->assertSame(0, CustomerAccount::count());
    }

    public function test_the_generated_password_is_unusable_until_reset(): void
    {
        Notification::fake();

        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $customer = $this->customerFor($company);

        $this->actingAs($user)->post(route('customers.portal-access.store', $customer), [
            'email' => 'borrower@example.com',
        ]);

        $account = CustomerAccount::where('customer_id', $customer->id)->first();

        // Nobody, including the staff member who provisioned it, knows
        // this password - it exists only so the column is non-null before
        // the customer sets their own via the reset link.
        $this->assertFalse(Hash::check('password', $account->password));
    }
}

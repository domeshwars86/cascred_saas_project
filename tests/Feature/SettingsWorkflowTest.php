<?php

namespace Tests\Feature;

use App\Domains\Branch\Models\Branch;
use App\Domains\Company\Actions\SeedDefaultRolesForCompanyAction;
use App\Domains\Company\Models\Company;
use App\Domains\Customer\Models\Customer;
use App\Domains\Loan\Models\Loan;
use App\Domains\Settings\Models\CompanySetting;
use App\Domains\Shared\Services\CurrentCompany;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * settings.update is a brand new permission built alongside this domain
 * (unlike report.view, there was no pre-existing unused enum case). Only
 * Admin gets it - SeedDefaultRolesForCompanyAction deliberately does not
 * add it to Branch Manager, since loan interest/amount bounds are a
 * financial policy decision, not day-to-day branch operation.
 */
class SettingsWorkflowTest extends TestCase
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

    public function test_an_admin_can_view_the_settings_page_with_no_row_yet(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);

        $response = $this->actingAs($user)->get(route('settings.edit'));

        $response->assertOk();
    }

    public function test_a_non_admin_cannot_view_or_update_settings(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]); // no role
        app(CurrentCompany::class)->set($company);

        $this->actingAs($user)->get(route('settings.edit'))->assertForbidden();
        $this->actingAs($user)->put(route('settings.update'), ['default_interest_rate' => 12])->assertForbidden();
    }

    public function test_an_admin_can_create_settings_for_the_first_time(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);

        $response = $this->actingAs($user)->put(route('settings.update'), [
            'default_interest_rate' => 14.5,
            'default_tenure_months' => 12,
            'min_loan_amount' => 5000,
            'max_loan_amount' => 200000,
            'grace_period_days' => 5,
            'penalty_rate_percentage' => 2.5,
        ]);

        $response->assertRedirect(route('settings.edit'));
        $this->assertDatabaseHas('company_settings', [
            'company_id' => $company->id,
            'default_interest_rate' => '14.50',
            'default_tenure_months' => 12,
            'min_loan_amount' => '5000.00',
            'max_loan_amount' => '200000.00',
            'grace_period_days' => 5,
            'penalty_rate_percentage' => '2.50',
        ]);
    }

    public function test_updating_settings_again_replaces_the_same_row_rather_than_creating_a_second_one(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        CompanySetting::factory()->for($company)->create(['default_interest_rate' => 10]);

        // grace_period_days is required by UpdateCompanySettingRequest even
        // though this test isn't exercising it - the DTO's own "3 if
        // absent" fallback (UpdateCompanySettingDTO::fromArray) only
        // applies to a value that made it past validation, not a missing
        // required field.
        $this->actingAs($user)->put(route('settings.update'), ['default_interest_rate' => 18, 'grace_period_days' => 3]);

        $this->assertSame(1, CompanySetting::where('company_id', $company->id)->count());
        $this->assertSame('18.00', CompanySetting::where('company_id', $company->id)->first()->default_interest_rate);
    }

    public function test_max_loan_amount_cannot_be_below_min_loan_amount(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);

        $response = $this->actingAs($user)->put(route('settings.update'), [
            'min_loan_amount' => 100000,
            'max_loan_amount' => 50000,
        ]);

        $response->assertSessionHasErrors('max_loan_amount');
    }

    public function test_grace_period_days_is_required(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);

        $response = $this->actingAs($user)->put(route('settings.update'), []);

        $response->assertSessionHasErrors('grace_period_days');
    }

    public function test_penalty_rate_percentage_cannot_exceed_100(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);

        $response = $this->actingAs($user)->put(route('settings.update'), [
            'grace_period_days' => 3,
            'penalty_rate_percentage' => 150,
        ]);

        $response->assertSessionHasErrors('penalty_rate_percentage');
    }

    public function test_penalty_rate_percentage_can_be_left_blank_to_charge_no_penalty(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);

        $response = $this->actingAs($user)->put(route('settings.update'), ['grace_period_days' => 3]);

        $response->assertRedirect(route('settings.edit'));
        $this->assertDatabaseHas('company_settings', [
            'company_id' => $company->id,
            'penalty_rate_percentage' => null,
        ]);
    }

    public function test_settings_are_isolated_per_company(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();
        $userA = $this->adminInCompany($companyA);
        app(CurrentCompany::class)->set($companyA);
        CompanySetting::factory()->for($companyB)->create(['default_interest_rate' => 99]);

        $response = $this->actingAs($userA)->get(route('settings.edit'));

        $response->assertViewHas('setting', null);
    }

    public function test_a_loan_below_the_companys_minimum_amount_is_rejected(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        CompanySetting::factory()->for($company)->create(['min_loan_amount' => 10000, 'max_loan_amount' => 500000]);
        $branch = Branch::factory()->for($company)->create();
        $customer = Customer::factory()->for($company)->create(['branch_id' => $branch->id]);

        $response = $this->actingAs($user)->post(route('loans.store'), [
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'principal_amount' => 5000,
            'interest_rate' => 12,
            'tenure_months' => 12,
        ]);

        $response->assertSessionHasErrors('principal_amount');
        $this->assertSame(0, Loan::count());
    }

    public function test_a_loan_above_the_companys_maximum_amount_is_rejected(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        CompanySetting::factory()->for($company)->create(['min_loan_amount' => 10000, 'max_loan_amount' => 500000]);
        $branch = Branch::factory()->for($company)->create();
        $customer = Customer::factory()->for($company)->create(['branch_id' => $branch->id]);

        $response = $this->actingAs($user)->post(route('loans.store'), [
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'principal_amount' => 750000,
            'interest_rate' => 12,
            'tenure_months' => 12,
        ]);

        $response->assertSessionHasErrors('principal_amount');
        $this->assertSame(0, Loan::count());
    }

    public function test_a_loan_within_the_companys_bounds_is_accepted(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        CompanySetting::factory()->for($company)->create(['min_loan_amount' => 10000, 'max_loan_amount' => 500000]);
        $branch = Branch::factory()->for($company)->create();
        $customer = Customer::factory()->for($company)->create(['branch_id' => $branch->id]);

        $response = $this->actingAs($user)->post(route('loans.store'), [
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'principal_amount' => 100000,
            'interest_rate' => 12,
            'tenure_months' => 12,
        ]);

        $response->assertRedirect();
        $this->assertSame(1, Loan::count());
    }

    public function test_a_loan_is_still_accepted_when_the_company_has_no_settings_row_at_all(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $branch = Branch::factory()->for($company)->create();
        $customer = Customer::factory()->for($company)->create(['branch_id' => $branch->id]);

        $response = $this->actingAs($user)->post(route('loans.store'), [
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'principal_amount' => 1,
            'interest_rate' => 12,
            'tenure_months' => 12,
        ]);

        $response->assertRedirect();
        $this->assertSame(1, Loan::count());
    }
}

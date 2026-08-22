<?php

namespace Tests\Feature;

use App\Domains\Branch\Models\Branch;
use App\Domains\Company\Models\Company;
use App\Domains\Customer\Models\Customer;
use App\Domains\Loan\Models\Loan;
use App\Domains\Shared\Services\CurrentCompany;
use App\Enums\LoanStatus;
use App\Enums\Permission as PermissionEnum;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class LoanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
    }

    public function test_a_loan_belongs_to_company_branch_and_customer(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $branch = Branch::factory()->for($company)->create();
        $customer = Customer::factory()->for($company)->create(['branch_id' => $branch->id]);

        $loan = Loan::factory()->for($company)->create([
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
        ]);

        $this->assertTrue($loan->company->is($company));
        $this->assertTrue($loan->branch->is($branch));
        $this->assertTrue($loan->customer->is($customer));
    }

    public function test_a_customer_has_many_loans(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $branch = Branch::factory()->for($company)->create();
        $customer = Customer::factory()->for($company)->create(['branch_id' => $branch->id]);

        Loan::factory()->for($company)->count(2)->create([
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
        ]);

        $this->assertCount(2, $customer->loans);
    }

    public function test_a_new_loan_defaults_to_pending_status(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);

        $loan = Loan::factory()->for($company)->create();

        $this->assertSame(LoanStatus::Pending, $loan->status);
    }

    public function test_principal_amount_and_interest_rate_are_decimal_not_float(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);

        $loan = Loan::factory()->for($company)->create([
            'principal_amount' => 100000,
            'interest_rate' => 12.5,
        ]);

        $this->assertIsString($loan->principal_amount);
        $this->assertIsString($loan->interest_rate);
        $this->assertSame('100000.00', $loan->principal_amount);
        $this->assertSame('12.50', $loan->interest_rate);
    }

    public function test_loan_number_must_be_unique_within_a_company(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);

        Loan::factory()->for($company)->create(['loan_number' => 'LN-0001']);

        $this->expectException(QueryException::class);

        Loan::factory()->for($company)->create(['loan_number' => 'LN-0001']);
    }

    public function test_loans_are_scoped_to_the_current_company(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();

        app(CurrentCompany::class)->set($companyA);
        Loan::factory()->for($companyA)->create(['loan_number' => 'A-LOAN']);

        app(CurrentCompany::class)->set($companyB);
        Loan::factory()->for($companyB)->create(['loan_number' => 'B-LOAN']);

        app(CurrentCompany::class)->set($companyA);
        $visible = Loan::all();

        $this->assertCount(1, $visible);
        $this->assertSame('A-LOAN', $visible->first()->loan_number);
    }

    public function test_loan_policy_is_auto_discovered(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $loan = Loan::factory()->for($company)->create();
        $user = User::factory()->create(['company_id' => $company->id]);

        // No explicit Gate::policy() registration anywhere in this codebase -
        // if this resolves at all, Laravel's default guesser found it.
        $this->assertNotNull(Gate::getPolicyFor($loan));
        $this->assertFalse($user->can('approve', $loan));
    }

    public function test_approving_a_loan_requires_both_permission_and_matching_company(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $loan = Loan::factory()->for($company)->create();

        $userWithoutPermission = User::factory()->create(['company_id' => $company->id]);
        $this->assertFalse($userWithoutPermission->can('approve', $loan));

        $otherCompany = Company::factory()->create();
        $userFromOtherCompany = User::factory()->create(['company_id' => $otherCompany->id]);
        app(PermissionRegistrar::class)->setPermissionsTeamId($otherCompany->id);
        Role::create(['name' => 'Admin', 'guard_name' => 'web', 'company_id' => $otherCompany->id])
            ->givePermissionTo(PermissionEnum::LoanApprove->value);
        $userFromOtherCompany->assignRole('Admin');

        // Permission held, but for the wrong company - must still fail.
        $this->assertFalse($userFromOtherCompany->can('approve', $loan));
    }
}

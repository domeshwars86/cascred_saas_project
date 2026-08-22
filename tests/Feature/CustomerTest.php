<?php

namespace Tests\Feature;

use App\Domains\Branch\Models\Branch;
use App\Domains\Company\Models\Company;
use App\Domains\Customer\Models\Customer;
use App\Domains\Shared\Services\CurrentCompany;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_customer_belongs_to_a_company_and_branch(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $branch = Branch::factory()->for($company)->create();

        $customer = Customer::factory()->for($company)->create(['branch_id' => $branch->id]);

        $this->assertTrue($customer->company->is($company));
        $this->assertTrue($customer->branch->is($branch));
    }

    public function test_customer_code_must_be_unique_within_a_company(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $branch = Branch::factory()->for($company)->create();

        Customer::factory()->for($company)->create(['branch_id' => $branch->id, 'customer_code' => 'CUST-0001']);

        $this->expectException(QueryException::class);

        Customer::factory()->for($company)->create(['branch_id' => $branch->id, 'customer_code' => 'CUST-0001']);
    }

    public function test_phone_must_be_unique_within_a_company(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $branch = Branch::factory()->for($company)->create();

        Customer::factory()->for($company)->create(['branch_id' => $branch->id, 'phone' => '9999999999']);

        $this->expectException(QueryException::class);

        Customer::factory()->for($company)->create(['branch_id' => $branch->id, 'phone' => '9999999999']);
    }

    public function test_different_companies_may_reuse_the_same_customer_code_and_phone(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();

        app(CurrentCompany::class)->set($companyA);
        $branchA = Branch::factory()->for($companyA)->create();
        Customer::factory()->for($companyA)->create([
            'branch_id' => $branchA->id,
            'customer_code' => 'CUST-0001',
            'phone' => '9999999999',
        ]);

        app(CurrentCompany::class)->set($companyB);
        $branchB = Branch::factory()->for($companyB)->create();
        $customerB = Customer::factory()->for($companyB)->create([
            'branch_id' => $branchB->id,
            'customer_code' => 'CUST-0001',
            'phone' => '9999999999',
        ]);

        $this->assertSame('CUST-0001', $customerB->customer_code);
    }

    public function test_customers_are_scoped_to_the_current_company(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();

        app(CurrentCompany::class)->set($companyA);
        $branchA = Branch::factory()->for($companyA)->create();
        Customer::factory()->for($companyA)->create(['branch_id' => $branchA->id, 'name' => 'A Customer']);

        app(CurrentCompany::class)->set($companyB);
        $branchB = Branch::factory()->for($companyB)->create();
        Customer::factory()->for($companyB)->create(['branch_id' => $branchB->id, 'name' => 'B Customer']);

        app(CurrentCompany::class)->set($companyA);
        $visible = Customer::all();

        $this->assertCount(1, $visible);
        $this->assertSame('A Customer', $visible->first()->name);
    }
}

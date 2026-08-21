<?php

namespace Tests\Feature;

use App\Domains\Branch\Models\Branch;
use App\Domains\Company\Models\Company;
use App\Domains\Employee\Models\Employee;
use App\Domains\Shared\Services\CurrentCompany;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_employee_belongs_to_a_user_company_and_branch(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);

        $user = User::factory()->create(['company_id' => $company->id]);
        $branch = Branch::factory()->for($company)->create();

        $employee = Employee::factory()->for($company)->create([
            'user_id' => $user->id,
            'branch_id' => $branch->id,
        ]);

        $this->assertTrue($employee->user->is($user));
        $this->assertTrue($employee->company->is($company));
        $this->assertTrue($employee->branch->is($branch));
    }

    public function test_an_employee_may_have_no_branch(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);

        $employee = Employee::factory()->for($company)->create(['branch_id' => null]);

        $this->assertNull($employee->branch_id);
        $this->assertNull($employee->branch);
    }

    public function test_a_user_has_one_employee_profile(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);

        $user = User::factory()->create(['company_id' => $company->id]);
        $employee = Employee::factory()->for($company)->create(['user_id' => $user->id]);

        $this->assertTrue($user->employee->is($employee));
    }

    public function test_employee_code_must_be_unique_within_a_company(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);

        Employee::factory()->for($company)->create(['employee_code' => 'EMP-0001']);

        $this->expectException(QueryException::class);

        Employee::factory()->for($company)->create(['employee_code' => 'EMP-0001']);
    }

    public function test_different_companies_may_reuse_the_same_employee_code(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();

        app(CurrentCompany::class)->set($companyA);
        Employee::factory()->for($companyA)->create(['employee_code' => 'EMP-0001']);

        app(CurrentCompany::class)->set($companyB);
        $employeeB = Employee::factory()->for($companyB)->create(['employee_code' => 'EMP-0001']);

        $this->assertSame('EMP-0001', $employeeB->employee_code);
    }

    public function test_employees_are_scoped_to_the_current_company(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();

        app(CurrentCompany::class)->set($companyA);
        Employee::factory()->for($companyA)->create(['employee_code' => 'A-EMP']);

        app(CurrentCompany::class)->set($companyB);
        Employee::factory()->for($companyB)->create(['employee_code' => 'B-EMP']);

        app(CurrentCompany::class)->set($companyA);
        $visible = Employee::all();

        $this->assertCount(1, $visible);
        $this->assertSame('A-EMP', $visible->first()->employee_code);
    }
}

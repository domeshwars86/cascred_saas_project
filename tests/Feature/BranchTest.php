<?php

namespace Tests\Feature;

use App\Domains\Branch\Models\Branch;
use App\Domains\Company\Models\Company;
use App\Domains\Shared\Services\CurrentCompany;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BranchTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_branch_belongs_to_its_company(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);

        $branch = Branch::factory()->for($company)->create();

        $this->assertTrue($branch->company->is($company));
    }

    public function test_a_company_has_many_branches(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);

        Branch::factory()->for($company)->count(3)->create();

        $this->assertCount(3, $company->branches);
    }

    public function test_branch_slugs_must_be_unique_within_a_company(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);

        Branch::factory()->for($company)->create(['slug' => 'main']);

        $this->expectException(QueryException::class);

        Branch::factory()->for($company)->create(['slug' => 'main']);
    }

    public function test_different_companies_may_reuse_the_same_branch_slug(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();

        app(CurrentCompany::class)->set($companyA);
        Branch::factory()->for($companyA)->create(['slug' => 'main']);

        app(CurrentCompany::class)->set($companyB);
        $branchB = Branch::factory()->for($companyB)->create(['slug' => 'main']);

        $this->assertSame('main', $branchB->slug);
    }

    public function test_branches_are_scoped_to_the_current_company(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();

        app(CurrentCompany::class)->set($companyA);
        Branch::factory()->for($companyA)->create(['name' => 'A Branch']);

        app(CurrentCompany::class)->set($companyB);
        Branch::factory()->for($companyB)->create(['name' => 'B Branch']);

        app(CurrentCompany::class)->set($companyA);
        $visible = Branch::all();

        $this->assertCount(1, $visible);
        $this->assertSame('A Branch', $visible->first()->name);
    }

    public function test_company_id_is_auto_filled_from_current_company_on_create(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);

        $branch = Branch::create(['name' => 'Auto-filled Branch', 'slug' => 'auto-filled']);

        $this->assertSame($company->id, $branch->company_id);
    }
}

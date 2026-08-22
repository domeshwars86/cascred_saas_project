<?php

namespace Tests\Feature;

use App\Domains\Company\Models\Company;
use App\Domains\Shared\Models\Tenant;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantCompanyTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_company_belongs_to_its_tenant(): void
    {
        $tenant = Tenant::factory()->create();
        $company = Company::factory()->for($tenant)->create();

        $this->assertTrue($company->tenant->is($tenant));
    }

    public function test_a_tenant_has_many_companies(): void
    {
        $tenant = Tenant::factory()->create();
        Company::factory()->for($tenant)->count(3)->create();

        $this->assertCount(3, $tenant->companies);
    }

    public function test_company_slugs_must_be_unique_within_a_tenant(): void
    {
        $tenant = Tenant::factory()->create();
        Company::factory()->for($tenant)->create(['slug' => 'main-branch']);

        $this->expectException(QueryException::class);

        Company::factory()->for($tenant)->create(['slug' => 'main-branch']);
    }

    public function test_different_tenants_may_reuse_the_same_company_slug(): void
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();

        Company::factory()->for($tenantA)->create(['slug' => 'main-branch']);
        $companyB = Company::factory()->for($tenantB)->create(['slug' => 'main-branch']);

        $this->assertSame('main-branch', $companyB->slug);
    }
}

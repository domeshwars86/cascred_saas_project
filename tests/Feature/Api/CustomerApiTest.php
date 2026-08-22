<?php

namespace Tests\Feature\Api;

use App\Domains\Branch\Models\Branch;
use App\Domains\Company\Models\Company;
use App\Domains\Customer\Models\Customer;
use App\Domains\Shared\Services\CurrentCompany;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Second API resource - same shape/concerns as LoanApiTest, so this
 * mirrors that file's cases rather than inventing new ones. See that
 * file's docblock for why Sanctum::actingAs() is used instead of a real
 * issued token.
 */
class CustomerApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_unauthenticated_request_is_rejected(): void
    {
        $response = $this->getJson('/api/v1/customers');

        $response->assertUnauthorized();
    }

    public function test_a_user_only_sees_their_own_companys_customers(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        app(CurrentCompany::class)->set($company);
        $branch = Branch::factory()->for($company)->create();
        $ownCustomer = Customer::factory()->for($company)->create(['branch_id' => $branch->id]);

        $otherCompany = Company::factory()->create();
        $otherBranch = Branch::factory()->for($otherCompany)->create();
        Customer::factory()->for($otherCompany)->create(['branch_id' => $otherBranch->id]);

        Sanctum::actingAs($user);
        $response = $this->getJson('/api/v1/customers');

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.id', $ownCustomer->id);
    }

    public function test_the_customer_resource_shape_hides_internal_ids(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        app(CurrentCompany::class)->set($company);
        $branch = Branch::factory()->for($company)->create();
        $customer = Customer::factory()->for($company)->create(['branch_id' => $branch->id, 'phone' => '9876543210']);

        Sanctum::actingAs($user);
        $response = $this->getJson("/api/v1/customers/{$customer->id}");

        $response->assertOk();
        $response->assertJsonPath('data.phone', '9876543210');
        $response->assertJsonPath('data.branch.name', $branch->name);
        $response->assertJsonMissingPath('data.company_id');
        $response->assertJsonMissingPath('data.branch_id');
    }

    public function test_a_customer_from_another_company_404s(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        app(CurrentCompany::class)->set($company);

        $otherCompany = Company::factory()->create();
        $otherBranch = Branch::factory()->for($otherCompany)->create();
        $foreignCustomer = Customer::factory()->for($otherCompany)->create(['branch_id' => $otherBranch->id]);

        Sanctum::actingAs($user);
        $response = $this->getJson("/api/v1/customers/{$foreignCustomer->id}");

        $response->assertNotFound();
    }
}

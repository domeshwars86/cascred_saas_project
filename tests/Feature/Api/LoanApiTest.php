<?php

namespace Tests\Feature\Api;

use App\Domains\Branch\Models\Branch;
use App\Domains\Company\Models\Company;
use App\Domains\Customer\Models\Customer;
use App\Domains\Loan\Models\Loan;
use App\Domains\Shared\Services\CurrentCompany;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * First API resource (CLAUDE.md #37). Sanctum::actingAs() is used rather
 * than issuing a real token through AuthTokenTest's endpoint - that
 * endpoint's own behavior is covered separately; here the concern is
 * authorization/tenant isolation/response shape once a request is
 * already authenticated.
 */
class LoanApiTest extends TestCase
{
    use RefreshDatabase;

    private function loanFor(Company $company, array $overrides = []): Loan
    {
        $branch = Branch::factory()->for($company)->create();
        $customer = Customer::factory()->for($company)->create(['branch_id' => $branch->id]);

        return Loan::factory()->for($company)->create(array_merge([
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
        ], $overrides));
    }

    public function test_an_unauthenticated_request_is_rejected(): void
    {
        $response = $this->getJson('/api/v1/loans');

        $response->assertUnauthorized();
    }

    public function test_a_user_with_no_company_gets_a_json_403_not_a_redirect(): void
    {
        $user = User::factory()->create(['company_id' => null]);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/loans');

        $response->assertForbidden();
        $response->assertJsonStructure(['message']);
    }

    public function test_a_user_only_sees_their_own_companys_loans(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        app(CurrentCompany::class)->set($company);
        $ownLoan = $this->loanFor($company);

        $otherCompany = Company::factory()->create();
        $this->loanFor($otherCompany);

        Sanctum::actingAs($user);
        $response = $this->getJson('/api/v1/loans');

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.id', $ownLoan->id);
    }

    public function test_the_loan_resource_shape_hides_internal_ids_and_stringifies_money(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        app(CurrentCompany::class)->set($company);
        $loan = $this->loanFor($company, ['principal_amount' => '150000.00', 'interest_rate' => '12.50']);

        Sanctum::actingAs($user);
        $response = $this->getJson("/api/v1/loans/{$loan->id}");

        $response->assertOk();
        $response->assertJsonPath('data.principal_amount', '150000.00');
        $response->assertJsonPath('data.interest_rate', '12.50');
        $response->assertJsonPath('data.customer.name', $loan->customer->name);
        $response->assertJsonPath('data.branch.name', $loan->branch->name);
        $response->assertJsonMissingPath('data.company_id');
    }

    public function test_a_loan_from_another_company_404s(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        app(CurrentCompany::class)->set($company);

        $otherCompany = Company::factory()->create();
        $foreignLoan = $this->loanFor($otherCompany);

        Sanctum::actingAs($user);
        $response = $this->getJson("/api/v1/loans/{$foreignLoan->id}");

        $response->assertNotFound();
    }
}

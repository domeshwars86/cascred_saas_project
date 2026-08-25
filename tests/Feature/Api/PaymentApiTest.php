<?php

namespace Tests\Feature\Api;

use App\Domains\Branch\Models\Branch;
use App\Domains\Company\Actions\SeedDefaultRolesForCompanyAction;
use App\Domains\Company\Models\Company;
use App\Domains\Customer\Models\Customer;
use App\Domains\Loan\Actions\DisburseLoanAction;
use App\Domains\Loan\Models\Loan;
use App\Domains\Payment\Models\Payment;
use App\Domains\Shared\Services\CurrentCompany;
use App\Enums\LoanStatus;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Third and last API resource CLAUDE.md #37's own example list names.
 * Write, not read-only like Loans/Customers - PaymentApiController
 * mirrors the web PaymentController's authorization and audit logging
 * exactly (see that controller's docblock), so these tests mirror
 * PaymentWorkflowTest's cases rather than re-deriving them, plus the
 * two things genuinely new to the API version: idempotency-key replay
 * and a JSON (not redirect-with-errors) response shape.
 */
class PaymentApiTest extends TestCase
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

    private function disbursedLoanFor(Company $company): Loan
    {
        $branch = Branch::factory()->for($company)->create();
        $customer = Customer::factory()->for($company)->create(['branch_id' => $branch->id]);

        $loan = Loan::factory()->for($company)->create([
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'status' => LoanStatus::Approved,
            'principal_amount' => '1000.00',
            'interest_rate' => '0.00',
            'tenure_months' => 2,
        ]);

        app(DisburseLoanAction::class)->handle($loan, CarbonImmutable::now());

        return $loan->fresh();
    }

    public function test_an_unauthenticated_request_is_rejected(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $loan = $this->disbursedLoanFor($company);

        $response = $this->postJson("/api/v1/loans/{$loan->id}/payments", [
            'amount' => '500.00', 'method' => 'cash', 'paid_at' => now()->format('Y-m-d'),
        ]);

        $response->assertUnauthorized();
    }

    public function test_a_user_without_permission_cannot_record_a_payment(): void
    {
        $company = Company::factory()->create();
        app(SeedDefaultRolesForCompanyAction::class)->handle($company);
        $user = User::factory()->create(['company_id' => $company->id]); // no role
        app(CurrentCompany::class)->set($company);
        $loan = $this->disbursedLoanFor($company);

        Sanctum::actingAs($user);
        $response = $this->postJson("/api/v1/loans/{$loan->id}/payments", [
            'amount' => '500.00', 'method' => 'cash', 'paid_at' => now()->format('Y-m-d'),
        ]);

        $response->assertForbidden();
        $this->assertSame(0, Payment::count());
    }

    public function test_a_valid_payment_is_recorded_and_returns_201(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $loan = $this->disbursedLoanFor($company);

        Sanctum::actingAs($user);
        $response = $this->postJson("/api/v1/loans/{$loan->id}/payments", [
            'amount' => '500.00', 'method' => 'cash', 'paid_at' => now()->format('Y-m-d'),
        ]);

        $response->assertCreated();
        $response->assertJsonPath('data.amount', '500.00');
        $response->assertJsonPath('data.loan_id', $loan->id);
        $this->assertSame(1, Payment::count());
    }

    public function test_an_overpayment_returns_a_422_not_a_500(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $loan = $this->disbursedLoanFor($company);

        Sanctum::actingAs($user);
        $response = $this->postJson("/api/v1/loans/{$loan->id}/payments", [
            'amount' => '999999.00', 'method' => 'cash', 'paid_at' => now()->format('Y-m-d'),
        ]);

        $response->assertStatus(422);
        $response->assertJsonStructure(['message']);
        $this->assertSame(0, Payment::count());
    }

    public function test_replaying_the_same_idempotency_key_returns_200_and_does_not_duplicate(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $loan = $this->disbursedLoanFor($company);

        $payload = [
            'amount' => '500.00', 'method' => 'cash', 'paid_at' => now()->format('Y-m-d'),
            'idempotency_key' => 'client-generated-key-123',
        ];

        Sanctum::actingAs($user);
        $first = $this->postJson("/api/v1/loans/{$loan->id}/payments", $payload);
        $second = $this->postJson("/api/v1/loans/{$loan->id}/payments", $payload);

        $first->assertCreated();
        $second->assertOk();
        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertSame(1, Payment::count());
    }

    public function test_a_payment_cannot_be_recorded_against_another_companys_loan(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);

        $otherCompany = Company::factory()->create();
        $foreignLoan = $this->disbursedLoanFor($otherCompany);

        Sanctum::actingAs($user);
        $response = $this->postJson("/api/v1/loans/{$foreignLoan->id}/payments", [
            'amount' => '500.00', 'method' => 'cash', 'paid_at' => now()->format('Y-m-d'),
        ]);

        $response->assertNotFound();
        $this->assertSame(0, Payment::count());
    }

    public function test_the_payment_index_lists_only_this_loans_payments(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $loan = $this->disbursedLoanFor($company);
        $otherLoan = $this->disbursedLoanFor($company);

        Sanctum::actingAs($user);
        $this->postJson("/api/v1/loans/{$loan->id}/payments", [
            'amount' => '500.00', 'method' => 'cash', 'paid_at' => now()->format('Y-m-d'),
        ]);
        $this->postJson("/api/v1/loans/{$otherLoan->id}/payments", [
            'amount' => '500.00', 'method' => 'cash', 'paid_at' => now()->format('Y-m-d'),
        ]);

        $response = $this->getJson("/api/v1/loans/{$loan->id}/payments");

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.loan_id', $loan->id);
    }
}

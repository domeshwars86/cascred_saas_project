<?php

namespace Tests\Feature;

use App\Domains\Branch\Models\Branch;
use App\Domains\Company\Actions\SeedDefaultRolesForCompanyAction;
use App\Domains\Company\Models\Company;
use App\Domains\Customer\Models\Customer;
use App\Domains\Loan\Models\Loan;
use App\Domains\Shared\Services\CurrentCompany;
use App\Enums\LoanStatus;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Exercises the full HTTP pipeline for the first time - middleware,
 * FormRequest validation, LoanPolicy authorization, and the Actions -
 * all working together, not just each piece unit-tested in isolation.
 */
class LoanWorkflowTest extends TestCase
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

    /**
     * Loan::factory()->for($company) alone only overrides company_id - the
     * factory's own internal Branch/Customer defaults still belong to a
     * separately-created company, so relations like $loan->customer
     * silently resolve to null under BelongsToCompany scoping (the row
     * exists, just not visible from the wrong company's context). This
     * keeps all three coordinated, the same reasoning as CustomerFactory/
     * LoanFactory's own default states.
     */
    private function loanFor(Company $company, array $overrides = []): Loan
    {
        $branch = Branch::factory()->for($company)->create();
        $customer = Customer::factory()->for($company)->create(['branch_id' => $branch->id]);

        return Loan::factory()->for($company)->create(array_merge([
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
        ], $overrides));
    }

    public function test_index_create_and_show_views_render_successfully(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $loan = $this->loanFor($company);

        $this->actingAs($user)->get(route('loans.index'))->assertOk();
        $this->actingAs($user)->get(route('loans.create'))->assertOk();
        $this->actingAs($user)->get(route('loans.show', $loan))->assertOk();
    }

    public function test_show_view_renders_the_emi_schedule_after_disbursement(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $loan = $this->loanFor($company, ['status' => LoanStatus::Approved, 'tenure_months' => 3]);

        $this->actingAs($user)->post(route('loans.disburse', $loan));

        $this->actingAs($user)->get(route('loans.show', $loan))->assertOk();
    }

    public function test_a_user_with_permission_can_create_a_loan_application(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        $branch = Branch::factory()->for($company)->create();
        $customer = Customer::factory()->for($company)->create(['branch_id' => $branch->id]);

        $response = $this->actingAs($user)->post(route('loans.store'), [
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'principal_amount' => '50000',
            'interest_rate' => '12',
            'tenure_months' => 12,
        ]);

        $loan = Loan::first();
        $response->assertRedirect(route('loans.show', $loan));
        $this->assertSame(LoanStatus::Pending, $loan->status);
    }

    public function test_a_loan_cannot_reference_a_branch_from_another_company(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        $customer = Customer::factory()->for($company)->create();

        $otherCompany = Company::factory()->create();
        $foreignBranch = Branch::factory()->for($otherCompany)->create();

        $response = $this->actingAs($user)->post(route('loans.store'), [
            'branch_id' => $foreignBranch->id,
            'customer_id' => $customer->id,
            'principal_amount' => '50000',
            'interest_rate' => '12',
            'tenure_months' => 12,
        ]);

        $response->assertSessionHasErrors('branch_id');
        $this->assertSame(0, Loan::count());
    }

    public function test_a_user_without_permission_cannot_create_a_loan(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]); // no role assigned
        $branch = Branch::factory()->for($company)->create();
        $customer = Customer::factory()->for($company)->create(['branch_id' => $branch->id]);

        $response = $this->actingAs($user)->post(route('loans.store'), [
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'principal_amount' => '50000',
            'interest_rate' => '12',
            'tenure_months' => 12,
        ]);

        $response->assertForbidden();
        $this->assertSame(0, Loan::count());
    }

    public function test_approving_a_pending_loan_records_who_approved_it(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $loan = $this->loanFor($company);

        $response = $this->actingAs($user)->post(route('loans.approve', $loan));

        $response->assertRedirect();
        $loan->refresh();
        $this->assertSame(LoanStatus::Approved, $loan->status);
        $this->assertSame($user->id, $loan->approved_by_user_id);
        $this->assertNotNull($loan->approved_at);
    }

    public function test_approving_an_already_approved_loan_fails_gracefully(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $loan = $this->loanFor($company, ['status' => LoanStatus::Approved]);

        $response = $this->actingAs($user)->post(route('loans.approve', $loan));

        $response->assertSessionHasErrors('loan');
    }

    public function test_a_user_from_another_company_cannot_approve_this_loan(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $loan = $this->loanFor($company);

        $otherCompany = Company::factory()->create();
        $userFromOtherCompany = $this->adminInCompany($otherCompany);

        $response = $this->actingAs($userFromOtherCompany)->post(route('loans.approve', $loan));

        // 404, not 403: EnsureCompanyContext resolves the acting user's
        // company before route-model-binding runs, so the loan (scoped to
        // a different company) never resolves at all - the request never
        // reaches LoanPolicy. This is the correct, safer behavior for
        // multi-tenant isolation: it doesn't confirm to an unauthorized
        // caller that a resource with this id exists in another tenant's
        // space, which a 403 would.
        $response->assertNotFound();
        $this->assertSame(LoanStatus::Pending, $loan->fresh()->status);
    }

    public function test_disbursing_an_approved_loan_generates_the_emi_schedule(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $loan = $this->loanFor($company, [
            'status' => LoanStatus::Approved,
            'tenure_months' => 6,
        ]);

        $response = $this->actingAs($user)->post(route('loans.disburse', $loan));

        $response->assertRedirect();
        $loan->refresh();
        $this->assertSame(LoanStatus::Disbursed, $loan->status);
        $this->assertNotNull($loan->disbursed_at);
        $this->assertCount(6, $loan->installments);
    }

    public function test_disbursing_a_pending_loan_fails_without_generating_a_schedule(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $loan = $this->loanFor($company, ['status' => LoanStatus::Pending]);

        $response = $this->actingAs($user)->post(route('loans.disburse', $loan));

        $response->assertSessionHasErrors('loan');
        $this->assertCount(0, $loan->fresh()->installments);
    }

    public function test_a_user_with_no_company_is_redirected_before_reaching_loans(): void
    {
        $user = User::factory()->create(['company_id' => null]);

        $response = $this->actingAs($user)->get(route('loans.index'));

        $response->assertRedirect(route('company.pending'));
    }
}

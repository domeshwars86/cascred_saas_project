<?php

namespace Tests\Feature;

use App\Domains\Branch\Models\Branch;
use App\Domains\Company\Actions\SeedDefaultRolesForCompanyAction;
use App\Domains\Company\Models\Company;
use App\Domains\Customer\Models\Customer;
use App\Domains\Loan\Actions\DisburseLoanAction;
use App\Domains\Loan\Models\Loan;
use App\Domains\Payment\Models\Payment;
use App\Domains\Shared\Services\CurrentCompany;
use App\Domains\Transaction\Models\Transaction;
use App\Enums\LoanStatus;
use App\Enums\TransactionType;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PaymentWorkflowTest extends TestCase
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

    public function test_a_user_with_permission_can_record_a_payment_over_http(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $loan = $this->disbursedLoanFor($company);

        $response = $this->actingAs($user)->post(route('loans.payments.store', $loan), [
            'amount' => '500.00',
            'method' => 'cash',
            'paid_at' => now()->format('Y-m-d'),
        ]);

        $response->assertRedirect();
        $this->assertSame(1, Payment::count());
        $this->assertSame(1, Transaction::where('type', TransactionType::Repayment)->count());
    }

    public function test_a_user_without_permission_cannot_record_a_payment(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]); // no role
        app(CurrentCompany::class)->set($company);
        $loan = $this->disbursedLoanFor($company);

        $response = $this->actingAs($user)->post(route('loans.payments.store', $loan), [
            'amount' => '500.00',
            'method' => 'cash',
            'paid_at' => now()->format('Y-m-d'),
        ]);

        $response->assertForbidden();
        $this->assertSame(0, Payment::count());
    }

    public function test_a_user_from_another_company_cannot_record_a_payment_on_this_loan(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $loan = $this->disbursedLoanFor($company);

        $otherCompany = Company::factory()->create();
        $userFromOtherCompany = $this->adminInCompany($otherCompany);

        $response = $this->actingAs($userFromOtherCompany)->post(route('loans.payments.store', $loan), [
            'amount' => '500.00',
            'method' => 'cash',
            'paid_at' => now()->format('Y-m-d'),
        ]);

        // 404, not 403 - see the matching comment in LoanWorkflowTest: the
        // loan (scoped to a different company) never resolves via route
        // model binding, so the request never reaches PaymentPolicy.
        $response->assertNotFound();
        $this->assertSame(0, Payment::count());
    }

    public function test_an_overpayment_returns_a_validation_error_not_a_500(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $loan = $this->disbursedLoanFor($company);

        $response = $this->actingAs($user)->post(route('loans.payments.store', $loan), [
            'amount' => '999999.00',
            'method' => 'cash',
            'paid_at' => now()->format('Y-m-d'),
        ]);

        $response->assertSessionHasErrors('payment');
        $this->assertSame(0, Payment::count());
    }

    public function test_the_loan_show_page_renders_the_payment_form_and_history(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $loan = $this->disbursedLoanFor($company);

        $this->actingAs($user)->post(route('loans.payments.store', $loan), [
            'amount' => '500.00',
            'method' => 'cash',
            'paid_at' => now()->format('Y-m-d'),
        ]);

        $this->actingAs($user)->get(route('loans.show', $loan))->assertOk();
    }

    /**
     * Regression test: loans.show used to re-query
     * $loan->payments()->latest('paid_at')->get() directly in the Blade
     * view instead of using LoanController::show()'s eager-loaded
     * 'payments' relation - a redundant duplicate query the view issued
     * regardless of how the controller eager-loaded its data. Neither a
     * plain page-renders assertion nor comparing query counts across
     * "few payments" vs "many payments" would have caught this: it's one
     * fixed extra query per page load either way (Eloquent returns every
     * matching row from a single query), and assertViewHas() only
     * inspects what the controller handed to the view, not what the
     * template itself does with it. Pinning the exact query count is the
     * only assertion that actually fails when this duplicate query comes
     * back - if a future change legitimately adds a query here, update
     * this number deliberately rather than loosening the assertion.
     */
    public function test_the_loan_show_page_does_not_issue_a_redundant_payments_query(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $loan = $this->disbursedLoanFor($company);
        $this->actingAs($user)->post(route('loans.payments.store', $loan), [
            'amount' => '100.00', 'method' => 'cash', 'paid_at' => now()->format('Y-m-d'),
        ]);

        $queryCount = 0;
        DB::listen(function () use (&$queryCount) {
            $queryCount++;
        });

        $this->actingAs($user)->get(route('loans.show', $loan))->assertOk();

        // loan, customer, branch, installments, payments, plus the navbar's
        // unread-notifications lookup (added when the notification inbox
        // was built) - one query each.
        $this->assertSame(6, $queryCount);
    }
}

<?php

namespace Tests\Feature;

use App\Domains\Audit\Actions\RecordAuditLogAction;
use App\Domains\Branch\Models\Branch;
use App\Domains\Company\Models\Company;
use App\Domains\Customer\Models\Customer;
use App\Domains\EMI\Actions\GenerateEMIScheduleAction;
use App\Domains\EMI\Actions\MarkOverdueInstallmentsAction;
use App\Domains\Loan\Models\Loan;
use App\Domains\Payment\Actions\RecordPaymentAction;
use App\Domains\Shared\Services\CurrentCompany;
use App\Enums\LoanStatus;
use App\Enums\PaymentMethod;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardMetricsTest extends TestCase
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

    public function test_total_loans_and_pending_approvals_are_counted_correctly(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $user = User::factory()->create(['company_id' => $company->id]);

        $this->loanFor($company, ['status' => LoanStatus::Pending]);
        $this->loanFor($company, ['status' => LoanStatus::Pending]);
        $this->loanFor($company, ['status' => LoanStatus::Approved]);
        $this->loanFor($company, ['status' => LoanStatus::Rejected]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertViewHas('totalLoans', 4);
        $response->assertViewHas('pendingApprovals', 2);
    }

    public function test_outstanding_principal_reflects_payments_made(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $user = User::factory()->create(['company_id' => $company->id]);

        $loan = $this->loanFor($company, [
            'status' => LoanStatus::Disbursed,
            'principal_amount' => '1000.00',
            'interest_rate' => '0.00',
            'tenure_months' => 2,
        ]);
        app(GenerateEMIScheduleAction::class)->handle($loan, CarbonImmutable::now());
        app(RecordPaymentAction::class)->handle($loan, '400.00', CarbonImmutable::now(), PaymentMethod::Cash);

        $response = $this->actingAs($user)->get(route('dashboard'));

        // 1000.00 total principal scheduled - 400.00 paid so far = 600.00.
        $response->assertViewHas('outstandingPrincipal', '600.00');
    }

    public function test_overdue_loans_count_installments_marked_overdue_by_the_daily_job(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $user = User::factory()->create(['company_id' => $company->id]);

        $loan = $this->loanFor($company, [
            'status' => LoanStatus::Disbursed,
            'tenure_months' => 2,
        ]);
        // Disbursed 3 months ago: both installments (due at +1 and +2
        // months) are well past their due date - loans:mark-overdue
        // (MarkOverdueInstallmentsAction) is what actually flags them
        // Overdue, per docs/domains/loan-emi-calculation.md #8; the
        // dashboard only counts what that job has already marked, it
        // doesn't compute "overdue" itself.
        app(GenerateEMIScheduleAction::class)->handle($loan, CarbonImmutable::now()->subMonths(3));
        app(MarkOverdueInstallmentsAction::class)->handle();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertViewHas('overdueLoanCount', 1);
    }

    public function test_a_loan_with_no_overdue_installments_is_not_counted(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $user = User::factory()->create(['company_id' => $company->id]);

        $loan = $this->loanFor($company, ['status' => LoanStatus::Disbursed, 'tenure_months' => 2]);
        // Disbursed today: due dates are in the future.
        app(GenerateEMIScheduleAction::class)->handle($loan, CarbonImmutable::now());
        app(MarkOverdueInstallmentsAction::class)->handle();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertViewHas('overdueLoanCount', 0);
    }

    public function test_a_past_due_installment_not_yet_processed_by_the_daily_job_is_not_counted(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $user = User::factory()->create(['company_id' => $company->id]);

        $loan = $this->loanFor($company, ['status' => LoanStatus::Disbursed, 'tenure_months' => 2]);
        // Past due, but loans:mark-overdue hasn't run yet - still Pending,
        // so the dashboard (which reads the stored status, not due_date)
        // correctly doesn't count it until the job does.
        app(GenerateEMIScheduleAction::class)->handle($loan, CarbonImmutable::now()->subMonths(3));

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertViewHas('overdueLoanCount', 0);
    }

    public function test_todays_and_monthly_collection_sum_payments_correctly(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $user = User::factory()->create(['company_id' => $company->id]);

        $loan = $this->loanFor($company, [
            'status' => LoanStatus::Disbursed,
            'principal_amount' => '1000.00',
            'interest_rate' => '0.00',
            'tenure_months' => 2,
        ]);
        app(GenerateEMIScheduleAction::class)->handle($loan, CarbonImmutable::now());
        app(RecordPaymentAction::class)->handle($loan, '300.00', CarbonImmutable::now(), PaymentMethod::Cash);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertViewHas('todaysCollection', '300.00');
        $response->assertViewHas('monthlyCollection', '300.00');
    }

    public function test_metrics_are_scoped_to_the_current_company(): void
    {
        $companyA = Company::factory()->create();
        app(CurrentCompany::class)->set($companyA);
        $this->loanFor($companyA, ['status' => LoanStatus::Pending]);
        $userA = User::factory()->create(['company_id' => $companyA->id]);

        $companyB = Company::factory()->create();
        app(CurrentCompany::class)->set($companyB);
        $this->loanFor($companyB, ['status' => LoanStatus::Pending]);
        $this->loanFor($companyB, ['status' => LoanStatus::Pending]);

        $response = $this->actingAs($userA)->get(route('dashboard'));

        $response->assertViewHas('totalLoans', 1);
    }

    public function test_collection_change_is_null_when_there_is_no_prior_period_to_compare_against(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $user = User::factory()->create(['company_id' => $company->id]);

        $loan = $this->loanFor($company, [
            'status' => LoanStatus::Disbursed,
            'principal_amount' => '1000.00',
            'interest_rate' => '0.00',
            'tenure_months' => 2,
        ]);
        app(GenerateEMIScheduleAction::class)->handle($loan, CarbonImmutable::now());
        app(RecordPaymentAction::class)->handle($loan, '300.00', CarbonImmutable::now(), PaymentMethod::Cash);

        $response = $this->actingAs($user)->get(route('dashboard'));

        // Nothing was collected yesterday or last month, so there is no
        // real baseline to compute a percentage against - the view must
        // get null, not a misleading "+100%". (assertViewHas() with a
        // null $value only asserts the key is present, not that it's
        // null - so the actual values are checked directly here.)
        $this->assertNull($response->viewData('todaysCollectionChange'));
        $this->assertNull($response->viewData('monthlyCollectionChange'));
    }

    public function test_todays_collection_change_reflects_a_real_increase_over_yesterday(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $user = User::factory()->create(['company_id' => $company->id]);

        $loan = $this->loanFor($company, [
            'status' => LoanStatus::Disbursed,
            'principal_amount' => '1000.00',
            'interest_rate' => '0.00',
            'tenure_months' => 2,
        ]);
        app(GenerateEMIScheduleAction::class)->handle($loan, CarbonImmutable::now());
        app(RecordPaymentAction::class)->handle($loan, '100.00', CarbonImmutable::now()->subDay(), PaymentMethod::Cash);
        app(RecordPaymentAction::class)->handle($loan, '150.00', CarbonImmutable::now(), PaymentMethod::Cash);

        $response = $this->actingAs($user)->get(route('dashboard'));

        // 100.00 yesterday -> 150.00 today = +50%.
        $response->assertViewHas('todaysCollectionChange', 50.0);
    }

    public function test_loan_status_breakdown_counts_every_status_including_zero(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $user = User::factory()->create(['company_id' => $company->id]);

        $this->loanFor($company, ['status' => LoanStatus::Pending]);
        $this->loanFor($company, ['status' => LoanStatus::Pending]);
        $this->loanFor($company, ['status' => LoanStatus::Disbursed]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        // Every LoanStatus case is present so the chart's legend never
        // silently drops a status that simply has zero loans right now.
        $this->assertSame([
            'pending' => 2,
            'approved' => 0,
            'rejected' => 0,
            'disbursed' => 1,
            'closed' => 0,
        ], $response->viewData('loanStatusBreakdown')->all());
    }

    public function test_collections_trend_covers_the_trailing_six_months_with_real_sums(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $user = User::factory()->create(['company_id' => $company->id]);

        $loan = $this->loanFor($company, [
            'status' => LoanStatus::Disbursed,
            'principal_amount' => '1000.00',
            'interest_rate' => '0.00',
            'tenure_months' => 2,
        ]);
        app(GenerateEMIScheduleAction::class)->handle($loan, CarbonImmutable::now());
        app(RecordPaymentAction::class)->handle($loan, '220.00', CarbonImmutable::now(), PaymentMethod::Cash);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $trend = $response->viewData('collectionsTrend');

        $this->assertCount(6, $trend);
        $this->assertSame(CarbonImmutable::now()->format('M Y'), $trend->keys()->last());
        $this->assertSame('220.00', $trend->last());
        // Every other month genuinely had no payments - real zeros, not
        // omitted or interpolated points.
        $this->assertSame('0.00', $trend->first());
    }

    public function test_recent_activity_lists_real_audit_log_entries_for_the_current_company(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $user = User::factory()->create(['company_id' => $company->id]);
        $loan = $this->loanFor($company, ['status' => LoanStatus::Approved]);

        app(RecordAuditLogAction::class)->handle(
            companyId: $company->id,
            user: $user,
            action: 'loan.approve',
            auditable: $loan,
        );

        $otherCompany = Company::factory()->create();
        $otherLoan = $this->loanFor($otherCompany);
        app(RecordAuditLogAction::class)->handle(
            companyId: $otherCompany->id,
            user: null,
            action: 'loan.approve',
            auditable: $otherLoan,
        );

        $response = $this->actingAs($user)->get(route('dashboard'));

        $activity = $response->viewData('recentActivity');

        $this->assertCount(1, $activity);
        $this->assertSame('loan.approve', $activity->first()->action);
        $this->assertSame($loan->id, $activity->first()->auditable_id);
    }
}

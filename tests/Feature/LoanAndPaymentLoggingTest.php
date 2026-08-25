<?php

namespace Tests\Feature;

use App\Domains\Branch\Models\Branch;
use App\Domains\Company\Actions\SeedDefaultRolesForCompanyAction;
use App\Domains\Company\Models\Company;
use App\Domains\Customer\Models\Customer;
use App\Domains\Loan\Actions\DisburseLoanAction;
use App\Domains\Loan\Models\Loan;
use App\Domains\Payment\Actions\RecordPaymentAction;
use App\Domains\Shared\Services\CurrentCompany;
use App\Enums\LoanStatus;
use App\Enums\PaymentMethod;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * The 'loan'/'payment' log channels (config/logging.php, CLAUDE.md #34),
 * wired up as the natural next increment after 'security'
 * (docs/architecture.md #7). Same testing approach as
 * AuthSecurityLoggingTest: assert the actual Log::channel()->info() call
 * rather than just that the action succeeds.
 */
class LoanAndPaymentLoggingTest extends TestCase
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

    private function loanFor(Company $company, array $overrides = []): Loan
    {
        $branch = Branch::factory()->for($company)->create();
        $customer = Customer::factory()->for($company)->create(['branch_id' => $branch->id]);

        return Loan::factory()->for($company)->create(array_merge([
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
        ], $overrides));
    }

    public function test_approving_a_loan_is_logged_to_the_loan_channel(): void
    {
        $company = Company::factory()->create();
        $admin = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $loan = $this->loanFor($company);

        Log::shouldReceive('channel')->with('loan')->andReturnSelf();
        Log::shouldReceive('info')->once()->with('Loan approved', [
            'loan_id' => $loan->id,
            'loan_number' => $loan->loan_number,
            'approved_by_user_id' => $admin->id,
        ]);

        $this->actingAs($admin)->post(route('loans.approve', $loan));
    }

    public function test_rejecting_a_loan_is_logged_to_the_loan_channel(): void
    {
        $company = Company::factory()->create();
        $admin = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $loan = $this->loanFor($company);

        Log::shouldReceive('channel')->with('loan')->andReturnSelf();
        Log::shouldReceive('info')->once()->with('Loan rejected', [
            'loan_id' => $loan->id,
            'loan_number' => $loan->loan_number,
        ]);

        $this->actingAs($admin)->post(route('loans.reject', $loan));
    }

    public function test_disbursing_a_loan_is_logged_to_the_loan_channel(): void
    {
        $company = Company::factory()->create();
        $admin = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $loan = $this->loanFor($company, ['status' => LoanStatus::Approved, 'principal_amount' => '50000.00']);

        Log::shouldReceive('channel')->with('loan')->andReturnSelf();
        Log::shouldReceive('info')->once()->with('Loan disbursed', [
            'loan_id' => $loan->id,
            'loan_number' => $loan->loan_number,
            'principal_amount' => '50000.00',
            'disbursed_by_user_id' => $admin->id,
        ]);

        $this->actingAs($admin)->post(route('loans.disburse', $loan));
    }

    public function test_recording_a_payment_is_logged_to_the_payment_channel(): void
    {
        $company = Company::factory()->create();
        $admin = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $loan = $this->loanFor($company, [
            'status' => LoanStatus::Approved,
            'principal_amount' => '1000.00',
            'interest_rate' => '0.00',
            'tenure_months' => 2,
        ]);
        app(DisburseLoanAction::class)->handle($loan, CarbonImmutable::now());

        Log::shouldReceive('channel')->with('payment')->andReturnSelf();
        Log::shouldReceive('info')->once()->with('Payment recorded', \Mockery::on(function (array $context) use ($loan, $admin) {
            return $context['loan_id'] === $loan->id
                && $context['amount'] === '500.00'
                && $context['method'] === 'cash'
                && $context['recorded_by_user_id'] === $admin->id;
        }));

        $this->actingAs($admin)->post(route('loans.payments.store', $loan), [
            'amount' => '500.00',
            'method' => 'cash',
            'paid_at' => now()->format('Y-m-d'),
        ]);
    }

    public function test_a_replayed_idempotency_key_is_logged_distinctly_from_a_new_payment(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $loan = $this->loanFor($company, [
            'status' => LoanStatus::Approved,
            'principal_amount' => '1000.00',
            'interest_rate' => '0.00',
            'tenure_months' => 2,
        ]);
        app(DisburseLoanAction::class)->handle($loan, CarbonImmutable::now());

        // First call is unmocked/real (writes to a real log file - no
        // assertion needed here, the "new payment" case is already
        // covered above) - only the replay path is under test.
        $payment = app(RecordPaymentAction::class)->handle(
            $loan, '500.00', CarbonImmutable::now(), PaymentMethod::Cash, idempotencyKey: 'retry-key-1'
        );

        Log::shouldReceive('channel')->with('payment')->andReturnSelf();
        Log::shouldReceive('info')->once()->with(
            'Payment idempotency key replayed - returning existing payment',
            ['payment_id' => $payment->id, 'loan_id' => $loan->id, 'idempotency_key' => 'retry-key-1']
        );

        app(RecordPaymentAction::class)->handle(
            $loan, '500.00', CarbonImmutable::now(), PaymentMethod::Cash, idempotencyKey: 'retry-key-1'
        );
    }
}

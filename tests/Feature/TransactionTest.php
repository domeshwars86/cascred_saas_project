<?php

namespace Tests\Feature;

use App\Domains\Branch\Models\Branch;
use App\Domains\Company\Models\Company;
use App\Domains\Customer\Models\Customer;
use App\Domains\Loan\Actions\DisburseLoanAction;
use App\Domains\Loan\Models\Loan;
use App\Domains\Payment\Actions\RecordPaymentAction;
use App\Domains\Shared\Services\CurrentCompany;
use App\Domains\Transaction\Exceptions\LedgerEntryIsImmutableException;
use App\Domains\Transaction\Models\Transaction;
use App\Enums\LoanStatus;
use App\Enums\PaymentMethod;
use App\Enums\TransactionType;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionTest extends TestCase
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

    public function test_disbursing_a_loan_creates_a_disbursement_transaction(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $loan = $this->loanFor($company, ['status' => LoanStatus::Approved, 'principal_amount' => '75000.00']);

        app(DisburseLoanAction::class)->handle($loan, CarbonImmutable::parse('2026-02-01'));

        $transaction = Transaction::sole();
        $this->assertSame(TransactionType::Disbursement, $transaction->type);
        $this->assertSame('75000.00', $transaction->amount);
        $this->assertTrue($transaction->reference->is($loan));
    }

    public function test_recording_a_payment_creates_a_repayment_transaction(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $loan = $this->loanFor($company, ['status' => LoanStatus::Approved, 'tenure_months' => 2, 'principal_amount' => '1000.00', 'interest_rate' => '0.00']);
        app(DisburseLoanAction::class)->handle($loan, CarbonImmutable::now());

        $payment = app(RecordPaymentAction::class)->handle($loan, '500.00', CarbonImmutable::now(), PaymentMethod::Cash);

        $repayment = Transaction::where('type', TransactionType::Repayment)->sole();
        $this->assertSame('500.00', $repayment->amount);
        $this->assertTrue($repayment->reference->is($payment));
    }

    public function test_an_idempotent_replay_does_not_create_a_duplicate_transaction(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $loan = $this->loanFor($company, ['status' => LoanStatus::Approved, 'tenure_months' => 2, 'principal_amount' => '1000.00', 'interest_rate' => '0.00']);
        app(DisburseLoanAction::class)->handle($loan, CarbonImmutable::now());

        app(RecordPaymentAction::class)->handle($loan, '500.00', CarbonImmutable::now(), PaymentMethod::Cash, 'idem-1');
        app(RecordPaymentAction::class)->handle($loan, '500.00', CarbonImmutable::now(), PaymentMethod::Cash, 'idem-1');

        $this->assertSame(1, Transaction::where('type', TransactionType::Repayment)->count());
    }

    public function test_a_transaction_cannot_be_modified_after_creation(): void
    {
        $transaction = Transaction::factory()->create();

        $transaction->description = 'edited after the fact';

        $this->expectException(LedgerEntryIsImmutableException::class);

        $transaction->save();
    }

    public function test_a_transaction_cannot_be_deleted(): void
    {
        $transaction = Transaction::factory()->create();

        $this->expectException(LedgerEntryIsImmutableException::class);

        $transaction->delete();
    }

    public function test_transactions_are_scoped_to_the_current_company(): void
    {
        $companyA = Company::factory()->create();
        app(CurrentCompany::class)->set($companyA);
        $loanA = $this->loanFor($companyA, ['status' => LoanStatus::Approved]);
        app(DisburseLoanAction::class)->handle($loanA, CarbonImmutable::now());

        $companyB = Company::factory()->create();
        app(CurrentCompany::class)->set($companyB);
        $loanB = $this->loanFor($companyB, ['status' => LoanStatus::Approved]);
        app(DisburseLoanAction::class)->handle($loanB, CarbonImmutable::now());

        app(CurrentCompany::class)->set($companyA);
        $this->assertCount(1, Transaction::all());
    }
}

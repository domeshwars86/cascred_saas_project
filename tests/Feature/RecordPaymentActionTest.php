<?php

namespace Tests\Feature;

use App\Domains\Company\Models\Company;
use App\Domains\EMI\Actions\GenerateEMIScheduleAction;
use App\Domains\Loan\Models\Loan;
use App\Domains\Payment\Actions\RecordPaymentAction;
use App\Domains\Payment\Exceptions\InvalidPaymentException;
use App\Domains\Payment\Models\Payment;
use App\Domains\Shared\Services\CurrentCompany;
use App\Enums\InstallmentStatus;
use App\Enums\PaymentMethod;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecordPaymentActionTest extends TestCase
{
    use RefreshDatabase;

    private function loanWithSchedule(string $principal, string $rate, int $tenure): Loan
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);

        $loan = Loan::factory()->for($company)->create([
            'principal_amount' => $principal,
            'interest_rate' => $rate,
            'tenure_months' => $tenure,
        ]);

        app(GenerateEMIScheduleAction::class)->handle($loan, CarbonImmutable::parse('2026-01-01'));

        return $loan->fresh();
    }

    public function test_a_full_installment_payment_marks_it_paid(): void
    {
        $loan = $this->loanWithSchedule('1000.00', '0.00', 2); // zero interest: EMI = 500.00 each
        $firstInstallment = $loan->installments()->orderBy('installment_number')->first();

        app(RecordPaymentAction::class)->handle($loan, '500.00', CarbonImmutable::now(), PaymentMethod::Cash);

        $firstInstallment->refresh();
        $this->assertSame(InstallmentStatus::Paid, $firstInstallment->status);
        $this->assertSame('500.00', $firstInstallment->paid_principal);
    }

    public function test_a_partial_payment_covers_interest_before_principal(): void
    {
        $loan = $this->loanWithSchedule('100000.00', '12.00', 12);
        $firstInstallment = $loan->installments()->orderBy('installment_number')->first();
        $interestDue = $firstInstallment->interest_component;

        // Pay less than the full EMI, but more than the interest component.
        $partialAmount = bcadd($interestDue, '10.00', 2);
        app(RecordPaymentAction::class)->handle($loan, $partialAmount, CarbonImmutable::now(), PaymentMethod::Cash);

        $firstInstallment->refresh();
        $this->assertSame($interestDue, $firstInstallment->paid_interest);
        $this->assertSame('10.00', $firstInstallment->paid_principal);
        $this->assertSame(InstallmentStatus::PartiallyPaid, $firstInstallment->status);
    }

    public function test_a_second_partial_payment_resumes_allocation_correctly(): void
    {
        $loan = $this->loanWithSchedule('100000.00', '12.00', 12);
        $firstInstallment = $loan->installments()->orderBy('installment_number')->first();
        $interestDue = $firstInstallment->interest_component;

        // First payment covers only part of the interest.
        $firstPayment = bcsub($interestDue, '20.00', 2);
        app(RecordPaymentAction::class)->handle($loan, $firstPayment, CarbonImmutable::now(), PaymentMethod::Cash);

        // Second payment: the remaining interest must be paid before any
        // principal, even though this is a separate payment event.
        app(RecordPaymentAction::class)->handle($loan, '20.00', CarbonImmutable::now(), PaymentMethod::Cash);

        $firstInstallment->refresh();
        $this->assertSame($interestDue, $firstInstallment->paid_interest);
        $this->assertSame('0.00', $firstInstallment->paid_principal);
        $this->assertSame(InstallmentStatus::PartiallyPaid, $firstInstallment->status);
    }

    public function test_a_payment_spanning_multiple_installments_pays_oldest_first(): void
    {
        $loan = $this->loanWithSchedule('1000.00', '0.00', 3); // zero interest: EMI = 333.33/333.33/333.34

        // Exactly the sum of the first two installments (333.33 + 333.33),
        // so the third is left untouched - a boundary chosen deliberately,
        // not a round number, to prove oldest-first ordering precisely.
        app(RecordPaymentAction::class)->handle($loan, '666.66', CarbonImmutable::now(), PaymentMethod::Cash);

        $installments = $loan->installments()->orderBy('installment_number')->get();
        $this->assertSame(InstallmentStatus::Paid, $installments[0]->status);
        $this->assertSame(InstallmentStatus::Paid, $installments[1]->status);
        $this->assertSame(InstallmentStatus::Pending, $installments[2]->status);
    }

    public function test_overpayment_beyond_outstanding_balance_throws(): void
    {
        $loan = $this->loanWithSchedule('1000.00', '0.00', 2);

        $this->expectException(InvalidPaymentException::class);

        app(RecordPaymentAction::class)->handle($loan, '5000.00', CarbonImmutable::now(), PaymentMethod::Cash);
    }

    public function test_zero_amount_throws(): void
    {
        $loan = $this->loanWithSchedule('1000.00', '0.00', 2);

        $this->expectException(InvalidPaymentException::class);

        app(RecordPaymentAction::class)->handle($loan, '0.00', CarbonImmutable::now(), PaymentMethod::Cash);
    }

    public function test_negative_amount_throws(): void
    {
        $loan = $this->loanWithSchedule('1000.00', '0.00', 2);

        $this->expectException(InvalidPaymentException::class);

        app(RecordPaymentAction::class)->handle($loan, '-100.00', CarbonImmutable::now(), PaymentMethod::Cash);
    }

    public function test_idempotency_key_prevents_a_duplicate_payment(): void
    {
        $loan = $this->loanWithSchedule('1000.00', '0.00', 2);

        $first = app(RecordPaymentAction::class)->handle(
            $loan, '500.00', CarbonImmutable::now(), PaymentMethod::Cash, 'idem-key-1'
        );
        $second = app(RecordPaymentAction::class)->handle(
            $loan, '500.00', CarbonImmutable::now(), PaymentMethod::Cash, 'idem-key-1'
        );

        $this->assertTrue($first->is($second));
        $this->assertSame(1, Payment::where('loan_id', $loan->id)->count());
    }

    public function test_payment_creates_one_allocation_row_per_installment_it_touched(): void
    {
        $loan = $this->loanWithSchedule('1000.00', '0.00', 3);

        $payment = app(RecordPaymentAction::class)->handle($loan, '666.66', CarbonImmutable::now(), PaymentMethod::Cash);

        $this->assertCount(2, $payment->allocations);
    }

    public function test_a_payment_that_only_partially_covers_the_final_installment_it_reaches(): void
    {
        // 700.00 exhausts the first two installments (666.66) and leaves
        // 33.34, which partially pays the third (333.34 owed) rather than
        // stopping - proving the loop doesn't stop at a whole-installment
        // boundary, only when the payment amount itself runs out.
        $loan = $this->loanWithSchedule('1000.00', '0.00', 3);

        app(RecordPaymentAction::class)->handle($loan, '700.00', CarbonImmutable::now(), PaymentMethod::Cash);

        $installments = $loan->installments()->orderBy('installment_number')->get();
        $this->assertSame(InstallmentStatus::Paid, $installments[0]->status);
        $this->assertSame(InstallmentStatus::Paid, $installments[1]->status);
        $this->assertSame(InstallmentStatus::PartiallyPaid, $installments[2]->status);
        $this->assertSame('33.34', $installments[2]->paid_principal);
    }

    public function test_a_payment_clears_penalty_before_interest_and_principal(): void
    {
        $loan = $this->loanWithSchedule('1000.00', '0.00', 2); // zero interest: EMI = 500.00 each
        $firstInstallment = $loan->installments()->orderBy('installment_number')->first();

        // Simulates what MarkOverdueInstallmentsAction would have already
        // charged - this test isolates RecordPaymentAction's allocation
        // order (docs/domains/loan-emi-calculation.md #5), not the
        // overdue/penalty detection itself (covered by
        // MarkOverdueInstallmentsActionTest).
        $firstInstallment->update(['status' => InstallmentStatus::Overdue, 'penalty_amount' => '50.00']);

        // Less than penalty + principal (50 + 500) - proving penalty is
        // deducted first, not principal.
        app(RecordPaymentAction::class)->handle($loan, '200.00', CarbonImmutable::now(), PaymentMethod::Cash);

        $firstInstallment->refresh();
        $this->assertSame('50.00', $firstInstallment->paid_penalty);
        $this->assertSame('0.00', $firstInstallment->paid_interest);
        $this->assertSame('150.00', $firstInstallment->paid_principal);
        $this->assertSame(InstallmentStatus::PartiallyPaid, $firstInstallment->status);
    }

    public function test_a_payment_does_not_recharge_penalty_already_paid(): void
    {
        $loan = $this->loanWithSchedule('1000.00', '0.00', 2);
        $firstInstallment = $loan->installments()->orderBy('installment_number')->first();
        $firstInstallment->update(['status' => InstallmentStatus::Overdue, 'penalty_amount' => '50.00']);

        app(RecordPaymentAction::class)->handle($loan, '50.00', CarbonImmutable::now(), PaymentMethod::Cash);
        app(RecordPaymentAction::class)->handle($loan, '500.00', CarbonImmutable::now(), PaymentMethod::Cash);

        $firstInstallment->refresh();
        $this->assertSame('50.00', $firstInstallment->paid_penalty);
        $this->assertSame('500.00', $firstInstallment->paid_principal);
        $this->assertSame(InstallmentStatus::Paid, $firstInstallment->status);
    }

    public function test_payment_and_allocations_are_scoped_to_current_company(): void
    {
        $loanA = $this->loanWithSchedule('1000.00', '0.00', 2);
        app(RecordPaymentAction::class)->handle($loanA, '500.00', CarbonImmutable::now(), PaymentMethod::Cash);

        $loanB = $this->loanWithSchedule('1000.00', '0.00', 2);
        app(RecordPaymentAction::class)->handle($loanB, '500.00', CarbonImmutable::now(), PaymentMethod::Cash);

        // loanWithSchedule leaves CurrentCompany set to loanB's company.
        $this->assertCount(1, Payment::all());
    }
}

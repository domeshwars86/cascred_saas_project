<?php

namespace App\Domains\Payment\Actions;

use App\Domains\Loan\Models\Loan;
use App\Domains\Payment\Events\PaymentReceived;
use App\Domains\Payment\Exceptions\InvalidPaymentException;
use App\Domains\Payment\Models\Payment;
use App\Domains\Payment\Models\PaymentAllocation;
use App\Domains\Transaction\Actions\RecordTransactionAction;
use App\Enums\InstallmentStatus;
use App\Enums\PaymentMethod;
use App\Enums\TransactionType;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Applies a payment to a Loan's outstanding EMI installments, in the
 * confirmed order (docs/domains/loan-emi-calculation.md #5): penalty,
 * then interest, then principal - oldest outstanding installment first.
 * penalty_component reads MarkOverdueInstallmentsAction's stored
 * penalty_amount (docs #9's "charged once when it becomes overdue") minus
 * whatever penalty this loan has already paid - installments that were
 * never late still have penalty_amount = 0, so this is a no-op for them.
 *
 * Concurrency (CLAUDE.md #21): the whole operation runs inside a DB
 * transaction with lockForUpdate() on the installments being modified, so
 * two payment requests against the same loan cannot both read the same
 * "amount outstanding" and double-allocate it.
 *
 * Idempotency (CLAUDE.md #22): an optional idempotency key lets a retried
 * request (e.g. a webhook redelivery) return the already-recorded Payment
 * instead of creating a duplicate.
 *
 * Deliberately does NOT treat an amount exceeding the outstanding balance
 * as a prepayment - #7 of the design doc requires an explicit tenure-vs-
 * EMI choice at the point of prepayment, which doesn't exist as a flow
 * yet. Overpayment throws InvalidPaymentException rather than guessing.
 */
class RecordPaymentAction
{
    public function __construct(
        private readonly RecordTransactionAction $recordTransaction,
    ) {}

    public function handle(
        Loan $loan,
        string $amount,
        CarbonImmutable $paidAt,
        PaymentMethod $method,
        ?string $idempotencyKey = null,
        ?User $recordedBy = null,
    ): Payment {
        if ($idempotencyKey !== null) {
            $existing = Payment::where('loan_id', $loan->id)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing) {
                Log::channel('payment')->info('Payment idempotency key replayed - returning existing payment', [
                    'payment_id' => $existing->id,
                    'loan_id' => $loan->id,
                    'idempotency_key' => $idempotencyKey,
                ]);

                return $existing;
            }
        }

        if (bccomp($amount, '0.00', 2) <= 0) {
            throw new InvalidPaymentException('Payment amount must be greater than zero.');
        }

        $payment = DB::transaction(function () use ($loan, $amount, $paidAt, $method, $idempotencyKey, $recordedBy) {
            $installments = $loan->installments()
                ->whereIn('status', [InstallmentStatus::Pending, InstallmentStatus::PartiallyPaid, InstallmentStatus::Overdue])
                ->orderBy('installment_number')
                ->lockForUpdate()
                ->get();

            $remaining = $amount;
            $totalPenalty = '0.00';
            $totalInterest = '0.00';
            $totalPrincipal = '0.00';

            // Computed and installments saved in this pass; PaymentAllocation
            // rows are deferred to a second pass below, since they need the
            // Payment's id, and the Payment can't be created until the total
            // amounts it allocated are known (only true once this loop ends).
            $pendingAllocations = [];

            foreach ($installments as $installment) {
                if (bccomp($remaining, '0.00', 2) <= 0) {
                    break;
                }

                $penaltyOwed = bcsub($installment->penalty_amount, $installment->paid_penalty, 2);
                $interestOwed = bcsub($installment->interest_component, $installment->paid_interest, 2);
                $principalOwed = bcsub($installment->principal_component, $installment->paid_principal, 2);

                if (bccomp($interestOwed, '0.00', 2) <= 0 && bccomp($principalOwed, '0.00', 2) <= 0) {
                    continue;
                }

                $penaltyPortion = $this->bcMin($remaining, $penaltyOwed);
                $remaining = bcsub($remaining, $penaltyPortion, 2);

                $interestPortion = $this->bcMin($remaining, $interestOwed);
                $remaining = bcsub($remaining, $interestPortion, 2);

                $principalPortion = $this->bcMin($remaining, $principalOwed);
                $remaining = bcsub($remaining, $principalPortion, 2);

                if (bccomp($penaltyPortion, '0.00', 2) === 0
                    && bccomp($interestPortion, '0.00', 2) === 0
                    && bccomp($principalPortion, '0.00', 2) === 0) {
                    continue;
                }

                $installment->paid_penalty = bcadd($installment->paid_penalty, $penaltyPortion, 2);
                $installment->paid_interest = bcadd($installment->paid_interest, $interestPortion, 2);
                $installment->paid_principal = bcadd($installment->paid_principal, $principalPortion, 2);

                $totalPaidOnInstallment = bcadd(
                    bcadd($installment->paid_penalty, $installment->paid_interest, 2),
                    $installment->paid_principal,
                    2
                );

                $installment->status = bccomp($totalPaidOnInstallment, $installment->emi_amount, 2) >= 0
                    ? InstallmentStatus::Paid
                    : InstallmentStatus::PartiallyPaid;

                $installment->save();

                $pendingAllocations[] = [
                    'installment_id' => $installment->id,
                    'penalty' => $penaltyPortion,
                    'interest' => $interestPortion,
                    'principal' => $principalPortion,
                ];

                $totalPenalty = bcadd($totalPenalty, $penaltyPortion, 2);
                $totalInterest = bcadd($totalInterest, $interestPortion, 2);
                $totalPrincipal = bcadd($totalPrincipal, $principalPortion, 2);
            }

            if (bccomp($remaining, '0.00', 2) > 0) {
                throw new InvalidPaymentException(
                    "Payment of {$amount} exceeds the outstanding balance on this loan's eligible installments."
                );
            }

            $payment = Payment::create([
                'company_id' => $loan->company_id,
                'loan_id' => $loan->id,
                'idempotency_key' => $idempotencyKey,
                'amount' => $amount,
                'allocated_penalty' => $totalPenalty,
                'allocated_interest' => $totalInterest,
                'allocated_principal' => $totalPrincipal,
                'method' => $method,
                'paid_at' => $paidAt,
                'recorded_by_user_id' => $recordedBy?->id,
            ]);

            foreach ($pendingAllocations as $row) {
                PaymentAllocation::create([
                    'company_id' => $loan->company_id,
                    'payment_id' => $payment->id,
                    'emi_installment_id' => $row['installment_id'],
                    'allocated_penalty' => $row['penalty'],
                    'allocated_interest' => $row['interest'],
                    'allocated_principal' => $row['principal'],
                ]);
            }

            $this->recordTransaction->handle(
                loan: $loan,
                type: TransactionType::Repayment,
                amount: $amount,
                reference: $payment,
                occurredAt: $paidAt,
                recordedBy: $recordedBy,
            );

            return $payment;
        });

        // Dispatched only after the transaction commits, not inside it -
        // same reasoning as DisburseLoanAction: a listener notifying
        // admins about a payment that then rolled back would be a real
        // bug, not just an ordering nicety.
        event(new PaymentReceived($payment));

        Log::channel('payment')->info('Payment recorded', [
            'payment_id' => $payment->id,
            'loan_id' => $loan->id,
            'amount' => (string) $payment->amount,
            'method' => $method->value,
            'recorded_by_user_id' => $recordedBy?->id,
        ]);

        return $payment;
    }

    private function bcMin(string $a, string $b): string
    {
        return bccomp($a, $b, 2) <= 0 ? $a : $b;
    }
}

<?php

namespace App\Domains\EMI\Actions;

use App\Domains\EMI\Services\EmiCalculator;
use App\Domains\Loan\Models\Loan;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Persists the schedule computed by EmiCalculator against a Loan. Named to
 * match CLAUDE.md #27's example list exactly (GenerateEMIScheduleAction).
 *
 * Not yet wired into a disbursement workflow (no DisburseLoanAction exists
 * yet - CLAUDE.md #20's example transaction sequence for "Loan
 * Disbursement" groups this together with updating the loan, creating a
 * disbursement transaction, and an audit record, none of which exist yet
 * either). Callable directly today; wiring happens when disbursement is
 * built.
 */
class GenerateEMIScheduleAction
{
    public function __construct(
        private readonly EmiCalculator $calculator,
    ) {}

    public function handle(Loan $loan, CarbonImmutable $disbursementDate): void
    {
        $schedule = $this->calculator->generateSchedule(
            principal: (string) $loan->principal_amount,
            annualRatePercent: (string) $loan->interest_rate,
            tenureMonths: $loan->tenure_months,
            disbursementDate: $disbursementDate,
        );

        DB::transaction(function () use ($loan, $schedule) {
            foreach ($schedule as $installment) {
                $loan->installments()->create([
                    'company_id' => $loan->company_id,
                    'installment_number' => $installment->installmentNumber,
                    'due_date' => $installment->dueDate,
                    'emi_amount' => $installment->emiAmount,
                    'principal_component' => $installment->principalComponent,
                    'interest_component' => $installment->interestComponent,
                    'outstanding_principal_after' => $installment->outstandingPrincipalAfter,
                ]);
            }
        });
    }
}

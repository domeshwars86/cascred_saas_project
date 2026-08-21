<?php

namespace App\Domains\Loan\Actions;

use App\Domains\EMI\Actions\GenerateEMIScheduleAction;
use App\Domains\Loan\Exceptions\LoanAlreadyClosedException;
use App\Domains\Loan\Exceptions\LoanAlreadyDisbursedException;
use App\Domains\Loan\Exceptions\LoanNotApprovedException;
use App\Domains\Loan\Models\Loan;
use App\Enums\LoanStatus;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Per CLAUDE.md #20's example "Loan Disbursement" transaction sequence:
 * update loan, generate EMI schedule, (create disbursement transaction /
 * accounting records / audit record - not implemented, the Transaction
 * and Audit domains don't exist yet). What's here is wrapped in one
 * transaction; the missing pieces are a known, explicitly flagged gap,
 * not a silent omission.
 */
class DisburseLoanAction
{
    public function __construct(
        private readonly GenerateEMIScheduleAction $generateSchedule,
    ) {}

    public function handle(Loan $loan, CarbonImmutable $disbursementDate): Loan
    {
        match ($loan->status) {
            LoanStatus::Approved => null,
            LoanStatus::Pending, LoanStatus::Rejected => throw new LoanNotApprovedException(
                "Loan {$loan->loan_number} must be approved before it can be disbursed."
            ),
            LoanStatus::Disbursed => throw new LoanAlreadyDisbursedException("Loan {$loan->loan_number} is already disbursed."),
            LoanStatus::Closed => throw new LoanAlreadyClosedException("Loan {$loan->loan_number} is already closed."),
        };

        return DB::transaction(function () use ($loan, $disbursementDate) {
            $loan->update([
                'status' => LoanStatus::Disbursed,
                'disbursed_at' => $disbursementDate,
            ]);

            $this->generateSchedule->handle($loan, $disbursementDate);

            return $loan;
        });
    }
}

<?php

namespace App\Domains\Loan\Actions;

use App\Domains\EMI\Actions\GenerateEMIScheduleAction;
use App\Domains\Loan\Exceptions\LoanAlreadyClosedException;
use App\Domains\Loan\Exceptions\LoanAlreadyDisbursedException;
use App\Domains\Loan\Exceptions\LoanNotApprovedException;
use App\Domains\Loan\Models\Loan;
use App\Domains\Transaction\Actions\RecordTransactionAction;
use App\Enums\LoanStatus;
use App\Enums\TransactionType;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Per CLAUDE.md #20's example "Loan Disbursement" transaction sequence:
 * update loan, create disbursement transaction, generate EMI schedule
 * (accounting records / audit record - not implemented, the Audit domain
 * doesn't exist yet). What's here is wrapped in one DB transaction; the
 * missing piece is a known, explicitly flagged gap, not a silent
 * omission.
 */
class DisburseLoanAction
{
    public function __construct(
        private readonly GenerateEMIScheduleAction $generateSchedule,
        private readonly RecordTransactionAction $recordTransaction,
    ) {}

    public function handle(Loan $loan, CarbonImmutable $disbursementDate, ?User $disbursedBy = null): Loan
    {
        match ($loan->status) {
            LoanStatus::Approved => null,
            LoanStatus::Pending, LoanStatus::Rejected => throw new LoanNotApprovedException(
                "Loan {$loan->loan_number} must be approved before it can be disbursed."
            ),
            LoanStatus::Disbursed => throw new LoanAlreadyDisbursedException("Loan {$loan->loan_number} is already disbursed."),
            LoanStatus::Closed => throw new LoanAlreadyClosedException("Loan {$loan->loan_number} is already closed."),
        };

        return DB::transaction(function () use ($loan, $disbursementDate, $disbursedBy) {
            $loan->update([
                'status' => LoanStatus::Disbursed,
                'disbursed_at' => $disbursementDate,
            ]);

            $this->recordTransaction->handle(
                loan: $loan,
                type: TransactionType::Disbursement,
                amount: (string) $loan->principal_amount,
                reference: $loan,
                occurredAt: $disbursementDate,
                recordedBy: $disbursedBy,
            );

            $this->generateSchedule->handle($loan, $disbursementDate);

            return $loan;
        });
    }
}

<?php

namespace App\Domains\Loan\Actions;

use App\Domains\EMI\Actions\GenerateEMIScheduleAction;
use App\Domains\Loan\Events\LoanDisbursed;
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
use Illuminate\Support\Facades\Log;

/**
 * Per CLAUDE.md #20's example "Loan Disbursement" transaction sequence:
 * update loan, create disbursement transaction, generate EMI schedule
 * (accounting records - not modeled as a separate concept from the
 * transaction/EMI rows already created here; audit record - created by
 * the controller after this Action returns, via RecordAuditLogAction,
 * not here). What's inside DB::transaction() is atomic together.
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

        DB::transaction(function () use ($loan, $disbursementDate, $disbursedBy) {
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
        });

        // Dispatched only after the transaction commits, not inside it -
        // a listener sending a notification for a disbursement that then
        // rolled back (if a later step in the closure had failed) would
        // be a real bug, not just an ordering nicety.
        event(new LoanDisbursed($loan));

        Log::channel('loan')->info('Loan disbursed', [
            'loan_id' => $loan->id,
            'loan_number' => $loan->loan_number,
            'principal_amount' => (string) $loan->principal_amount,
            'disbursed_by_user_id' => $disbursedBy?->id,
        ]);

        return $loan;
    }
}

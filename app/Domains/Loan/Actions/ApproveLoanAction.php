<?php

namespace App\Domains\Loan\Actions;

use App\Domains\Loan\Events\LoanApproved;
use App\Domains\Loan\Exceptions\LoanAlreadyApprovedException;
use App\Domains\Loan\Exceptions\LoanAlreadyClosedException;
use App\Domains\Loan\Exceptions\LoanAlreadyDisbursedException;
use App\Domains\Loan\Exceptions\LoanAlreadyRejectedException;
use App\Domains\Loan\Models\Loan;
use App\Enums\LoanStatus;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class ApproveLoanAction
{
    public function handle(Loan $loan, User $approvedBy): Loan
    {
        match ($loan->status) {
            LoanStatus::Pending => null,
            LoanStatus::Approved => throw new LoanAlreadyApprovedException("Loan {$loan->loan_number} is already approved."),
            LoanStatus::Rejected => throw new LoanAlreadyRejectedException("Loan {$loan->loan_number} was already rejected."),
            LoanStatus::Disbursed => throw new LoanAlreadyDisbursedException("Loan {$loan->loan_number} is already disbursed."),
            LoanStatus::Closed => throw new LoanAlreadyClosedException("Loan {$loan->loan_number} is already closed."),
        };

        $loan->update([
            'status' => LoanStatus::Approved,
            'approved_by_user_id' => $approvedBy->id,
            'approved_at' => now(),
        ]);

        event(new LoanApproved($loan));

        Log::channel('loan')->info('Loan approved', [
            'loan_id' => $loan->id,
            'loan_number' => $loan->loan_number,
            'approved_by_user_id' => $approvedBy->id,
        ]);

        return $loan;
    }
}

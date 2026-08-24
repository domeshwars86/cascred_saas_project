<?php

namespace App\Domains\Loan\Actions;

use App\Domains\Loan\Events\LoanRejected;
use App\Domains\Loan\Exceptions\LoanAlreadyApprovedException;
use App\Domains\Loan\Exceptions\LoanAlreadyClosedException;
use App\Domains\Loan\Exceptions\LoanAlreadyDisbursedException;
use App\Domains\Loan\Exceptions\LoanAlreadyRejectedException;
use App\Domains\Loan\Models\Loan;
use App\Enums\LoanStatus;
use Illuminate\Support\Facades\Log;

class RejectLoanAction
{
    public function handle(Loan $loan): Loan
    {
        match ($loan->status) {
            LoanStatus::Pending => null,
            LoanStatus::Approved => throw new LoanAlreadyApprovedException("Loan {$loan->loan_number} was already approved and cannot be rejected."),
            LoanStatus::Rejected => throw new LoanAlreadyRejectedException("Loan {$loan->loan_number} is already rejected."),
            LoanStatus::Disbursed => throw new LoanAlreadyDisbursedException("Loan {$loan->loan_number} is already disbursed and cannot be rejected."),
            LoanStatus::Closed => throw new LoanAlreadyClosedException("Loan {$loan->loan_number} is already closed."),
        };

        $loan->update(['status' => LoanStatus::Rejected]);

        event(new LoanRejected($loan));

        Log::channel('loan')->info('Loan rejected', [
            'loan_id' => $loan->id,
            'loan_number' => $loan->loan_number,
        ]);

        return $loan;
    }
}

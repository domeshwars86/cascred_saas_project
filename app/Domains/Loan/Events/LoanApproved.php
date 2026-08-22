<?php

namespace App\Domains\Loan\Events;

use App\Domains\Loan\Models\Loan;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Per CLAUDE.md #31's named example list. Dispatched from
 * ApproveLoanAction after the status transition succeeds.
 */
class LoanApproved
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Loan $loan,
    ) {}
}

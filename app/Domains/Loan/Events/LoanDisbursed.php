<?php

namespace App\Domains\Loan\Events;

use App\Domains\Loan\Models\Loan;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Per CLAUDE.md #31's named example list. Dispatched from
 * DisburseLoanAction after the status transition and EMI schedule
 * generation both succeed.
 */
class LoanDisbursed
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Loan $loan,
    ) {}
}

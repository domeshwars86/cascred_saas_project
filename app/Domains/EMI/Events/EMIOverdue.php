<?php

namespace App\Domains\EMI\Events;

use App\Domains\EMI\Models\EmiInstallment;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Per CLAUDE.md #31's named example list - the one event from that list
 * that was still missing (docs/architecture.md #4 flagged this
 * explicitly). Dispatched from MarkOverdueInstallmentsAction once per
 * installment that transitions into Overdue status on a given run - not
 * re-fired for an installment that was already Overdue and stays that
 * way, but fired again if a partial payment flips it back to
 * PartiallyPaid and it's still short come the next run, since that's a
 * genuinely new "still overdue" fact worth surfacing, not a repeat of
 * the same one.
 */
class EMIOverdue
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly EmiInstallment $installment,
    ) {}
}

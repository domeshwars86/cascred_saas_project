<?php

namespace App\Console\Commands;

use App\Domains\EMI\Actions\MarkOverdueInstallmentsAction;
use Illuminate\Console\Command;

/**
 * Scheduled daily (routes/console.php) - see MarkOverdueInstallmentsAction
 * for the actual overdue/penalty rules
 * (docs/domains/loan-emi-calculation.md #8-9).
 */
class MarkOverdueInstallmentsCommand extends Command
{
    protected $signature = 'loans:mark-overdue';

    protected $description = "Mark past-due EMI installments overdue and charge each company's configured penalty";

    public function handle(MarkOverdueInstallmentsAction $action): int
    {
        $count = $action->handle();

        $this->info("Marked {$count} installment(s) overdue.");

        return self::SUCCESS;
    }
}

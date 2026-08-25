<?php

namespace App\Domains\EMI\Actions;

use App\Domains\EMI\Events\EMIOverdue;
use App\Domains\EMI\Models\EmiInstallment;
use App\Domains\Settings\Models\CompanySetting;
use App\Enums\InstallmentStatus;
use Illuminate\Support\Carbon;

/**
 * Marks EmiInstallments overdue and charges the one-time penalty, per
 * docs/domains/loan-emi-calculation.md #8-9:
 *
 * - An installment becomes overdue once its due_date is more than the
 *   company's grace_period_days in the past (default 3, per company
 *   setting - see CompanySetting) and it isn't fully paid.
 * - The penalty is a percentage of the installment's still-outstanding
 *   amount (emi_amount minus whatever's already been paid toward it),
 *   charged ONCE - not recomputed on every run. penalty_amount already
 *   being non-zero is what makes this idempotent: a company that hasn't
 *   configured penalty_rate_percentage simply never gets one charged.
 *
 * Runs across every company in one pass (see routes/console.php's daily
 * schedule) rather than per-company, since this needs to sweep the whole
 * emi_installments table regardless of which company owns each row -
 * withoutCompanyScope() is used explicitly for that, the same documented
 * escape hatch BelongsToCompany itself provides.
 *
 * Dispatches EMIOverdue once per installment that transitions into
 * Overdue status on a given run, notifying the company's admins
 * (App\Domains\EMI\Listeners\NotifyAdminsOfInstallmentOverdue) - the
 * last of CLAUDE.md #31's named example events that was still missing.
 */
class MarkOverdueInstallmentsAction
{
    public function handle(?Carbon $today = null): int
    {
        $today = ($today ?? Carbon::today())->startOfDay();

        $graceDaysByCompany = CompanySetting::withoutCompanyScope()
            ->pluck('grace_period_days', 'company_id');

        $penaltyRateByCompany = CompanySetting::withoutCompanyScope()
            ->pluck('penalty_rate_percentage', 'company_id');

        // Eager-loaded so the EMIOverdue listener (dispatched per row
        // below) doesn't N+1 the loan_number it needs for the
        // notification message - this runs as a batch job, but there's
        // no reason to accept avoidable per-row queries just because it's
        // not a hot request path.
        $installments = EmiInstallment::withoutCompanyScope()
            ->with('loan')
            ->whereIn('status', [InstallmentStatus::Pending, InstallmentStatus::PartiallyPaid])
            ->get();

        $markedCount = 0;

        foreach ($installments as $installment) {
            $graceDays = $graceDaysByCompany->get($installment->company_id, 3);
            $overdueSince = $installment->due_date->copy()->addDays($graceDays);

            if ($today->lessThanOrEqualTo($overdueSince)) {
                continue;
            }

            $installment->status = InstallmentStatus::Overdue;

            // penalty_amount only ever gets set here, once - a second run
            // finding this same installment still overdue must not
            // recharge it, so the check is against the stored amount, not
            // "status === Overdue" (a partial payment can flip status back
            // to PartiallyPaid without erasing an already-charged penalty).
            if (bccomp($installment->penalty_amount, '0.00', 2) === 0) {
                $penaltyRate = $penaltyRateByCompany->get($installment->company_id);

                if ($penaltyRate !== null) {
                    $outstanding = bcsub($installment->emi_amount, $this->totalPaid($installment), 2);
                    $installment->penalty_amount = bcdiv(bcmul($outstanding, (string) $penaltyRate, 4), '100', 2);
                }
            }

            $installment->save();
            $markedCount++;

            event(new EMIOverdue($installment));
        }

        return $markedCount;
    }

    private function totalPaid(EmiInstallment $installment): string
    {
        return bcadd(
            bcadd($installment->paid_penalty, $installment->paid_interest, 2),
            $installment->paid_principal,
            2
        );
    }
}

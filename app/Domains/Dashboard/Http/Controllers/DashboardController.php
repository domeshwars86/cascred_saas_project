<?php

namespace App\Domains\Dashboard\Http\Controllers;

use App\Domains\Audit\Models\AuditLog;
use App\Domains\EMI\Models\EmiInstallment;
use App\Domains\Loan\Models\Loan;
use App\Domains\Payment\Models\Payment;
use App\Enums\InstallmentStatus;
use App\Enums\LoanStatus;
use App\Http\Controllers\Controller;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Per CLAUDE.md #9's read-heavy flow (Controller -> Query -> Database ->
 * View, "do not force unnecessary layers onto simple read operations") -
 * plain aggregate queries here, no Action/Service layer, since there's no
 * business logic or reuse need yet, just reads.
 *
 * First slice of #48's dashboard list. Deliberately excludes Revenue and
 * Interest Income - those need an accounting definition decided first
 * (e.g. is "revenue" collected interest, or accrued interest? realized on
 * payment or on schedule?), the same reasoning #18 required for the EMI
 * formula itself before writing code - and Branch/Employee Performance,
 * which need their own grouping/comparison design, not a quick addition
 * here.
 *
 * "Overdue" reads EmiInstallment's stored Overdue status, set daily by
 * loans:mark-overdue (MarkOverdueInstallmentsAction) - not computed live
 * from due_date, since "overdue" has meant "past due_date +
 * grace_period_days" (a per-company setting) since
 * docs/domains/loan-emi-calculation.md #8 was confirmed, and only that
 * job knows each installment's company's grace period.
 */
class DashboardController extends Controller
{
    public function index(): View
    {
        $totalPrincipalScheduled = (string) EmiInstallment::sum('principal_component');
        $totalPrincipalPaid = (string) EmiInstallment::sum('paid_principal');

        $todaysCollection = $this->sumPayments(today(), today());
        $yesterdaysCollection = $this->sumPayments(today()->subDay(), today()->subDay());
        $monthlyCollection = $this->sumPayments(now()->startOfMonth(), now());
        $lastMonthCollection = $this->sumPayments(
            now()->subMonthNoOverflow()->startOfMonth(),
            now()->subMonthNoOverflow()->endOfMonth(),
        );

        return view('dashboard', [
            'totalLoans' => Loan::count(),
            'pendingApprovals' => Loan::where('status', LoanStatus::Pending)->count(),
            'outstandingPrincipal' => bcsub($totalPrincipalScheduled, $totalPrincipalPaid, 2),
            'overdueLoanCount' => EmiInstallment::where('status', InstallmentStatus::Overdue)
                ->distinct('loan_id')
                ->count('loan_id'),
            'todaysCollection' => $todaysCollection,
            'todaysCollectionChange' => $this->percentChange($yesterdaysCollection, $todaysCollection),
            'monthlyCollection' => $monthlyCollection,
            'monthlyCollectionChange' => $this->percentChange($lastMonthCollection, $monthlyCollection),
            'loanStatusBreakdown' => $this->loanStatusBreakdown(),
            'collectionsTrend' => $this->collectionsTrend(),
            'recentActivity' => $this->recentActivity(),
        ]);
    }

    /**
     * bcadd(..., '0', 2) normalizes to a fixed 2-decimal string: SQLite's
     * SUM() (used by the fast test DB) doesn't preserve DECIMAL(18,2)
     * scale the way MySQL does, returning "300" instead of "300.00" for a
     * whole-number sum - this makes the output consistent regardless of
     * which DB driver is behind it.
     */
    private function sumPayments(CarbonInterface $from, CarbonInterface $to): string
    {
        return bcadd(
            (string) Payment::whereBetween('paid_at', [$from->startOfDay(), $to->endOfDay()])->sum('amount'),
            '0',
            2,
        );
    }

    /**
     * Signed percentage change from $previous to $current, or null when
     * $previous is zero (no baseline to compare against - showing "+100%"
     * or similar in that case would be misleading, not informative, so
     * the view simply omits the trend badge rather than fabricate one).
     */
    private function percentChange(string $previous, string $current): ?float
    {
        if (bccomp($previous, '0', 2) === 0) {
            return null;
        }

        $delta = bcsub($current, $previous, 4);

        return (float) bcmul(bcdiv($delta, $previous, 6), '100', 2);
    }

    /**
     * Real counts per LoanStatus case, feeding the loan-mix chart. Cases
     * with zero loans are still included (as 0) so the chart's legend
     * always reflects every possible status, not just the ones currently
     * in use.
     *
     * @return Collection<string, int>
     */
    private function loanStatusBreakdown(): Collection
    {
        $counts = Loan::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return collect(LoanStatus::cases())
            ->mapWithKeys(fn (LoanStatus $status) => [
                $status->value => (int) ($counts[$status->value] ?? 0),
            ]);
    }

    /**
     * Real monthly collection totals for the trailing 6 months (oldest
     * first), keyed by a short month label. Feeds the collections-trend
     * chart - every point is a real Payment sum, never interpolated or
     * estimated.
     *
     * @return Collection<string, string>
     */
    private function collectionsTrend(): Collection
    {
        return collect(range(5, 0))
            ->mapWithKeys(function (int $monthsAgo) {
                $month = now()->subMonthsNoOverflow($monthsAgo);

                return [
                    $month->format('M Y') => $this->sumPayments($month->copy()->startOfMonth(), $month->copy()->endOfMonth()),
                ];
            });
    }

    /**
     * Latest audited actions (loan approvals/rejections/disbursements,
     * payments recorded, ...) for the activity timeline - real
     * AuditLog rows (RecordAuditLogAction, App\Domains\Audit), already
     * company-scoped via AuditLog's BelongsToCompany trait. Never
     * synthesized: if nothing has happened yet, the timeline is empty.
     *
     * @return Collection<int, AuditLog>
     */
    private function recentActivity(): Collection
    {
        return AuditLog::with('user')->latest('created_at')->limit(8)->get();
    }
}

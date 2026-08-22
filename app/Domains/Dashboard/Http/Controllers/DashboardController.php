<?php

namespace App\Domains\Dashboard\Http\Controllers;

use App\Domains\EMI\Models\EmiInstallment;
use App\Domains\Loan\Models\Loan;
use App\Domains\Payment\Models\Payment;
use App\Enums\InstallmentStatus;
use App\Enums\LoanStatus;
use App\Http\Controllers\Controller;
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
 * "Overdue" is computed live from due_date, not from EmiInstallment's
 * stored Overdue status - nothing in this codebase sets that status yet
 * (it would need a scheduled command, not built). The stored enum case
 * exists for when that job is added; the dashboard doesn't depend on it.
 */
class DashboardController extends Controller
{
    public function index(): View
    {
        $totalPrincipalScheduled = (string) EmiInstallment::sum('principal_component');
        $totalPrincipalPaid = (string) EmiInstallment::sum('paid_principal');

        return view('dashboard', [
            'totalLoans' => Loan::count(),
            'pendingApprovals' => Loan::where('status', LoanStatus::Pending)->count(),
            'outstandingPrincipal' => bcsub($totalPrincipalScheduled, $totalPrincipalPaid, 2),
            'overdueLoanCount' => EmiInstallment::where('due_date', '<', today())
                ->whereIn('status', [InstallmentStatus::Pending, InstallmentStatus::PartiallyPaid])
                ->distinct('loan_id')
                ->count('loan_id'),
            // bcadd(..., '0', 2) normalizes to a fixed 2-decimal string:
            // SQLite's SUM() (used by the fast test DB) doesn't preserve
            // DECIMAL(18,2) scale the way MySQL does, returning "300"
            // instead of "300.00" for a whole-number sum - this makes the
            // output consistent regardless of which DB driver is behind it.
            'todaysCollection' => bcadd((string) Payment::whereDate('paid_at', today())->sum('amount'), '0', 2),
            'monthlyCollection' => bcadd((string) Payment::whereMonth('paid_at', now()->month)
                ->whereYear('paid_at', now()->year)
                ->sum('amount'), '0', 2),
        ]);
    }
}

<?php

namespace App\Domains\Report\Http\Controllers;

use App\Domains\Branch\Models\Branch;
use App\Domains\Loan\Models\Loan;
use App\Domains\Shared\Services\CurrentCompany;
use App\Enums\LoanStatus;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * report.view/report.export have existed in the Permission enum since it
 * was first created, but never had an implementation - same situation
 * customer.delete was in before today. No bound model to check a Policy
 * against (this is a cross-cutting view over Loan data, not a "Report"
 * entity of its own), so authorize() is called with just the raw
 * permission string - spatie/laravel-permission's
 * register_permission_check_method registers a Gate hook that resolves
 * any "resource.action" string against the user's permissions directly,
 * the same mechanism every FormRequest in this codebase already relies
 * on for $user->can(Permission::X->value) checks.
 *
 * One report type for now (Loans) - Collection/Overdue reports are a
 * natural next addition, not built speculatively ahead of a real need.
 */
class ReportController extends Controller
{
    public function loans(Request $request): View
    {
        $this->authorize(Permission::ReportView->value);

        $companyId = app(CurrentCompany::class)->id();

        return view('reports.loans', [
            'loans' => $this->filteredLoans($request)->with(['customer', 'branch'])->paginate(20)->withQueryString(),
            'branches' => Branch::where('company_id', $companyId)->orderBy('name')->get(),
            'statuses' => LoanStatus::cases(),
        ]);
    }

    public function exportLoans(Request $request): StreamedResponse
    {
        $this->authorize(Permission::ReportExport->value);

        $loans = $this->filteredLoans($request)->with(['customer', 'branch'])->get();

        return response()->streamDownload(function () use ($loans) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, ['Loan Number', 'Customer', 'Branch', 'Principal', 'Interest Rate', 'Tenure (months)', 'Status', 'Applied On']);

            foreach ($loans as $loan) {
                fputcsv($handle, [
                    $loan->loan_number,
                    $loan->customer->name,
                    $loan->branch->name,
                    $loan->principal_amount,
                    $loan->interest_rate,
                    $loan->tenure_months,
                    $loan->status->value,
                    $loan->created_at->format('Y-m-d'),
                ]);
            }

            fclose($handle);
        }, 'loans-report-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    /**
     * @return Builder<Loan>
     */
    private function filteredLoans(Request $request): Builder
    {
        return Loan::query()
            ->when($request->filled('status'), fn (Builder $query) => $query->where('status', $request->string('status')))
            ->when($request->filled('branch_id'), fn (Builder $query) => $query->where('branch_id', $request->integer('branch_id')))
            ->when($request->filled('date_from'), fn (Builder $query) => $query->whereDate('created_at', '>=', $request->string('date_from')))
            ->when($request->filled('date_to'), fn (Builder $query) => $query->whereDate('created_at', '<=', $request->string('date_to')))
            ->latest();
    }
}

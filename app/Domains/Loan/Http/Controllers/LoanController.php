<?php

namespace App\Domains\Loan\Http\Controllers;

use App\Domains\Audit\Actions\RecordAuditLogAction;
use App\Domains\Branch\Models\Branch;
use App\Domains\Customer\Models\Customer;
use App\Domains\Loan\Actions\ApproveLoanAction;
use App\Domains\Loan\Actions\CreateLoanAction;
use App\Domains\Loan\Actions\DisburseLoanAction;
use App\Domains\Loan\Actions\RejectLoanAction;
use App\Domains\Loan\DTO\StoreLoanDTO;
use App\Domains\Loan\Exceptions\LoanAlreadyApprovedException;
use App\Domains\Loan\Exceptions\LoanAlreadyClosedException;
use App\Domains\Loan\Exceptions\LoanAlreadyDisbursedException;
use App\Domains\Loan\Exceptions\LoanAlreadyRejectedException;
use App\Domains\Loan\Exceptions\LoanNotApprovedException;
use App\Domains\Loan\Http\Requests\StoreLoanRequest;
use App\Domains\Loan\Models\Loan;
use App\Domains\Settings\Models\CompanySetting;
use App\Domains\Shared\Services\CurrentCompany;
use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Controller stays thin per CLAUDE.md #13: receive request, validate
 * (delegated to StoreLoanRequest), convert to DTO, call an Action, return
 * a response. No business logic, no direct Eloquent writes here.
 */
class LoanController extends Controller
{
    public function index(): View
    {
        $loans = Loan::with(['customer', 'branch'])
            ->latest()
            ->paginate(20);

        return view('loans.index', ['loans' => $loans]);
    }

    public function create(): View
    {
        $this->authorize('create', Loan::class);

        $companyId = app(CurrentCompany::class)->id();

        return view('loans.create', [
            'branches' => Branch::where('company_id', $companyId)->orderBy('name')->get(),
            'customers' => Customer::where('company_id', $companyId)->orderBy('name')->get(),
            'setting' => CompanySetting::where('company_id', $companyId)->first(),
        ]);
    }

    public function store(StoreLoanRequest $request, CreateLoanAction $action): RedirectResponse
    {
        $loan = $action->handle(
            companyId: app(CurrentCompany::class)->id(),
            dto: StoreLoanDTO::fromArray($request->validated()),
        );

        return redirect()->route('loans.show', $loan)->with('status', 'loan-created');
    }

    public function show(Loan $loan): View
    {
        $loan->load([
            'customer', 'branch', 'approvedBy',
            'installments' => fn ($query) => $query->orderBy('installment_number'),
            // Was a fresh $loan->payments()->latest('paid_at')->get() query
            // inside the view - eager-loaded here instead, same reasoning
            // as installments above.
            'payments' => fn ($query) => $query->orderBy('paid_at', 'desc'),
        ]);

        return view('loans.show', ['loan' => $loan]);
    }

    public function approve(Loan $loan, ApproveLoanAction $action, RecordAuditLogAction $audit, Request $request): RedirectResponse
    {
        $this->authorize('approve', $loan);

        $previousStatus = $loan->status->value;

        try {
            $action->handle($loan, $request->user());
        } catch (LoanAlreadyApprovedException|LoanAlreadyRejectedException|LoanAlreadyDisbursedException|LoanAlreadyClosedException $e) {
            return back()->withErrors(['loan' => $e->getMessage()]);
        }

        $audit->handle(
            companyId: $loan->company_id,
            user: $request->user(),
            action: 'loan.approve',
            auditable: $loan,
            oldValues: ['status' => $previousStatus],
            newValues: ['status' => $loan->status->value],
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return back()->with('status', 'loan-approved');
    }

    public function reject(Loan $loan, RejectLoanAction $action, RecordAuditLogAction $audit, Request $request): RedirectResponse
    {
        $this->authorize('reject', $loan);

        $previousStatus = $loan->status->value;

        try {
            $action->handle($loan);
        } catch (LoanAlreadyApprovedException|LoanAlreadyRejectedException|LoanAlreadyDisbursedException|LoanAlreadyClosedException $e) {
            return back()->withErrors(['loan' => $e->getMessage()]);
        }

        $audit->handle(
            companyId: $loan->company_id,
            user: $request->user(),
            action: 'loan.reject',
            auditable: $loan,
            oldValues: ['status' => $previousStatus],
            newValues: ['status' => $loan->status->value],
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return back()->with('status', 'loan-rejected');
    }

    public function disburse(Loan $loan, DisburseLoanAction $action, RecordAuditLogAction $audit, Request $request): RedirectResponse
    {
        $this->authorize('disburse', $loan);

        $previousStatus = $loan->status->value;

        try {
            $action->handle($loan, CarbonImmutable::now(), $request->user());
        } catch (LoanNotApprovedException|LoanAlreadyDisbursedException|LoanAlreadyClosedException $e) {
            return back()->withErrors(['loan' => $e->getMessage()]);
        }

        $audit->handle(
            companyId: $loan->company_id,
            user: $request->user(),
            action: 'loan.disburse',
            auditable: $loan,
            oldValues: ['status' => $previousStatus],
            newValues: ['status' => $loan->status->value, 'principal_amount' => (string) $loan->principal_amount],
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return back()->with('status', 'loan-disbursed');
    }
}

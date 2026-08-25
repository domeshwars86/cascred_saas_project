<?php

namespace App\Domains\Customer\Http\Controllers\Portal;

use App\Domains\Loan\Models\Loan;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Authorization here is deliberately NOT the RBAC/Policy model staff use
 * - a customer has no roles or permissions, only one rule: can only ever
 * see data belonging to their own customer_id. BelongsToCompany (via
 * EnsurePortalCompanyContext) keeps this within the right company, but
 * that alone isn't enough - two customers can share a company, so
 * show() explicitly checks $loan->customer_id against the authenticated
 * account's own customer_id, the same way a foreign company's loan
 * would 404 for staff, a foreign customer's loan 404s here even though
 * it's the same company.
 */
class PortalDashboardController extends Controller
{
    public function index(): View
    {
        $account = Auth::guard('customer')->user();

        $loans = Loan::where('customer_id', $account->customer_id)
            ->latest()
            ->get();

        return view('portal.dashboard', ['loans' => $loans]);
    }

    public function show(Loan $loan): View
    {
        $account = Auth::guard('customer')->user();

        abort_unless($loan->customer_id === $account->customer_id, 404);

        $loan->load([
            'installments' => fn ($query) => $query->orderBy('installment_number'),
            'payments' => fn ($query) => $query->orderBy('paid_at', 'desc'),
        ]);

        return view('portal.loans.show', ['loan' => $loan]);
    }
}

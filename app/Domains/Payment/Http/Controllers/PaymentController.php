<?php

namespace App\Domains\Payment\Http\Controllers;

use App\Domains\Audit\Actions\RecordAuditLogAction;
use App\Domains\Loan\Models\Loan;
use App\Domains\Payment\Actions\RecordPaymentAction;
use App\Domains\Payment\Exceptions\InvalidPaymentException;
use App\Domains\Payment\Http\Requests\StorePaymentRequest;
use App\Domains\Payment\Models\Payment;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;

class PaymentController extends Controller
{
    public function store(
        Loan $loan,
        StorePaymentRequest $request,
        RecordPaymentAction $action,
        RecordAuditLogAction $audit,
    ): RedirectResponse {
        $this->authorize('create', [Payment::class, $loan]);

        try {
            $payment = $action->handle(
                loan: $loan,
                amount: (string) $request->validated('amount'),
                paidAt: CarbonImmutable::parse($request->validated('paid_at')),
                method: PaymentMethod::from($request->validated('method')),
                recordedBy: $request->user(),
            );
        } catch (InvalidPaymentException $e) {
            return back()->withErrors(['payment' => $e->getMessage()]);
        }

        $audit->handle(
            companyId: $loan->company_id,
            user: $request->user(),
            action: 'payment.create',
            auditable: $payment,
            newValues: [
                'amount' => (string) $payment->amount,
                'allocated_interest' => (string) $payment->allocated_interest,
                'allocated_principal' => (string) $payment->allocated_principal,
            ],
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return back()->with('status', 'payment-recorded');
    }
}

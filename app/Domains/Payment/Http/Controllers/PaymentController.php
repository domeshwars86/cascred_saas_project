<?php

namespace App\Domains\Payment\Http\Controllers;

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
    public function store(Loan $loan, StorePaymentRequest $request, RecordPaymentAction $action): RedirectResponse
    {
        $this->authorize('create', [Payment::class, $loan]);

        try {
            $action->handle(
                loan: $loan,
                amount: (string) $request->validated('amount'),
                paidAt: CarbonImmutable::parse($request->validated('paid_at')),
                method: PaymentMethod::from($request->validated('method')),
                recordedBy: $request->user(),
            );
        } catch (InvalidPaymentException $e) {
            return back()->withErrors(['payment' => $e->getMessage()]);
        }

        return back()->with('status', 'payment-recorded');
    }
}

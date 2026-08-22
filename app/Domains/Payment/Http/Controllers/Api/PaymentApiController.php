<?php

namespace App\Domains\Payment\Http\Controllers\Api;

use App\Domains\Audit\Actions\RecordAuditLogAction;
use App\Domains\Loan\Models\Loan;
use App\Domains\Payment\Actions\RecordPaymentAction;
use App\Domains\Payment\Exceptions\InvalidPaymentException;
use App\Domains\Payment\Http\Requests\StorePaymentRequest;
use App\Domains\Payment\Http\Resources\PaymentResource;
use App\Domains\Payment\Models\Payment;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Nested under /loans/{loan}/payments, matching the existing web route
 * shape (loans.payments.store) rather than a flat /api/v1/payments - a
 * Payment always belongs to exactly one Loan, so the URL says so.
 *
 * store() mirrors PaymentController::store() exactly: same Policy check
 * ('create', [Payment::class, $loan]), same RecordPaymentAction call, same
 * audit log entry - a payment recorded via the API is exactly as real
 * (and exactly as audited, CLAUDE.md #35) as one recorded through the
 * browser, not a lesser or differently-tracked path. The one addition is
 * idempotency_key, genuinely relevant here in a way it isn't for the web
 * form (see StorePaymentRequest's docblock).
 */
class PaymentApiController extends Controller
{
    public function index(Loan $loan): AnonymousResourceCollection
    {
        return PaymentResource::collection(
            $loan->payments()->latest('paid_at')->paginate(20)
        );
    }

    public function store(
        Loan $loan,
        StorePaymentRequest $request,
        RecordPaymentAction $action,
        RecordAuditLogAction $audit,
    ): JsonResponse {
        $this->authorize('create', [Payment::class, $loan]);

        try {
            $payment = $action->handle(
                loan: $loan,
                amount: (string) $request->validated('amount'),
                paidAt: CarbonImmutable::parse($request->validated('paid_at')),
                method: PaymentMethod::from($request->validated('method')),
                idempotencyKey: $request->validated('idempotency_key'),
                recordedBy: $request->user(),
            );
        } catch (InvalidPaymentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        // An idempotency-key replay (RecordPaymentAction returning the
        // already-recorded Payment instead of creating a new one) isn't a
        // creation - wasRecentlyCreated is false for a model returned via
        // a plain lookup, so this only audits and returns 201 for an
        // actually-new payment, 200 for a replay.
        if (! $payment->wasRecentlyCreated) {
            return (new PaymentResource($payment))->response()->setStatusCode(200);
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

        return (new PaymentResource($payment))->response()->setStatusCode(201);
    }
}

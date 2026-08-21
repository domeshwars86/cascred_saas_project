<?php

namespace App\Domains\Payment\Events;

use App\Domains\Payment\Models\Payment;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Per CLAUDE.md #31's named example list. Dispatched from
 * RecordPaymentAction after the payment and its allocations are
 * persisted. Not fired on an idempotent replay (RecordPaymentAction
 * returns the existing Payment early in that case, before this point).
 */
class PaymentReceived
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Payment $payment,
    ) {}
}

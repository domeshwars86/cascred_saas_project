<?php

namespace App\Domains\Payment\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * loan_id is included (unlike LoanResource/CustomerResource omitting
 * their own company_id/branch_id) - it's not an internal scoping
 * mechanic being hidden, it's the actual business fact of which loan
 * this payment belongs to, useful even nested under
 * /loans/{loan}/payments where the caller already knows it.
 */
class PaymentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'loan_id' => $this->loan_id,
            'amount' => (string) $this->amount,
            'allocated_penalty' => (string) $this->allocated_penalty,
            'allocated_interest' => (string) $this->allocated_interest,
            'allocated_principal' => (string) $this->allocated_principal,
            'method' => $this->method->value,
            'paid_at' => $this->paid_at->toIso8601String(),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}

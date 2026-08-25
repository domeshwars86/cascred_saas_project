<?php

namespace App\Domains\Loan\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Shapes a Loan for the API - CLAUDE.md #37's "never expose internal
 * database structures unnecessarily": no company_id/branch_id/customer_id
 * raw foreign keys, nested customer/branch objects instead, and money
 * fields cast to string rather than the float a naive json_encode of an
 * Eloquent decimal attribute could produce - the same "never float for
 * money" principle (#19) applied to API output, not just storage/
 * calculation.
 */
class LoanResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'loan_number' => $this->loan_number,
            'customer' => [
                'id' => $this->customer_id,
                'name' => $this->whenLoaded('customer', fn () => $this->customer->name),
            ],
            'branch' => [
                'id' => $this->branch_id,
                'name' => $this->whenLoaded('branch', fn () => $this->branch->name),
            ],
            'principal_amount' => (string) $this->principal_amount,
            'interest_rate' => (string) $this->interest_rate,
            'interest_method' => $this->interest_method->value,
            'tenure_months' => $this->tenure_months,
            'status' => $this->status->value,
            'approved_at' => $this->approved_at?->toIso8601String(),
            'disbursed_at' => $this->disbursed_at?->toIso8601String(),
            'closed_at' => $this->closed_at?->toIso8601String(),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}

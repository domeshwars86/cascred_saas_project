<?php

namespace App\Domains\Customer\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Same shaping rules as LoanResource: no raw company_id/branch_id
 * foreign keys, a nested branch object instead, per CLAUDE.md #37.
 */
class CustomerResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'customer_code' => $this->customer_code,
            'name' => $this->name,
            'phone' => $this->phone,
            'status' => $this->status->value,
            'branch' => [
                'id' => $this->branch_id,
                'name' => $this->whenLoaded('branch', fn () => $this->branch->name),
            ],
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}

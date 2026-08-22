<?php

namespace App\Domains\Payment\Models;

use App\Domains\EMI\Models\EmiInstallment;
use App\Domains\Shared\Models\Concerns\BelongsToCompany;
use Database\Factories\PaymentAllocationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * How much of a single Payment was applied to one specific EmiInstallment.
 * A Payment spanning multiple installments has one row per installment it
 * touched. No soft-deletes: an allocation has no independent meaning
 * without its parent Payment (cascadeOnDelete on payment_id).
 */
#[Fillable(['company_id', 'payment_id', 'emi_installment_id', 'allocated_penalty', 'allocated_interest', 'allocated_principal'])]
class PaymentAllocation extends Model
{
    /** @use HasFactory<PaymentAllocationFactory> */
    use BelongsToCompany, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'allocated_penalty' => 'decimal:2',
            'allocated_interest' => 'decimal:2',
            'allocated_principal' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Payment, $this>
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /**
     * @return BelongsTo<EmiInstallment, $this>
     */
    public function installment(): BelongsTo
    {
        return $this->belongsTo(EmiInstallment::class, 'emi_installment_id');
    }
}

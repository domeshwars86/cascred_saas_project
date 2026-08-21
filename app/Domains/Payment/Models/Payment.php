<?php

namespace App\Domains\Payment\Models;

use App\Domains\Loan\Models\Loan;
use App\Domains\Shared\Models\Concerns\BelongsToCompany;
use App\Enums\PaymentMethod;
use App\Models\User;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A single payment received against a Loan. The totals here
 * (allocated_penalty/interest/principal) are sums across whatever
 * EmiInstallments this payment touched - PaymentAllocation holds the
 * per-installment breakdown. Soft-deletes: a payment is a financial audit
 * trail entry (CLAUDE.md #35), never casually removed.
 */
#[Fillable([
    'company_id', 'loan_id', 'idempotency_key', 'amount',
    'allocated_penalty', 'allocated_interest', 'allocated_principal',
    'method', 'paid_at', 'recorded_by_user_id',
])]
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use BelongsToCompany, HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'allocated_penalty' => 'decimal:2',
            'allocated_interest' => 'decimal:2',
            'allocated_principal' => 'decimal:2',
            'method' => PaymentMethod::class,
            'paid_at' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Loan, $this>
     */
    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }

    /**
     * @return HasMany<PaymentAllocation, $this>
     */
    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }
}

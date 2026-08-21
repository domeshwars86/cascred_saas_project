<?php

namespace App\Domains\Transaction\Models;

use App\Domains\Loan\Models\Loan;
use App\Domains\Shared\Models\Concerns\BelongsToCompany;
use App\Domains\Transaction\Exceptions\LedgerEntryIsImmutableException;
use App\Enums\TransactionType;
use App\Models\User;
use Database\Factories\TransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * An append-only ledger entry recording a movement of money on a Loan -
 * a Disbursement or a Repayment today. Distinct from Payment, which owns
 * the repayment business logic (allocation, concurrency, idempotency);
 * this is the resulting audit-trail record of that movement, and of a
 * disbursement, which has no other record of its own.
 *
 * Immutable once created: save() throws on an existing row, delete()
 * throws unconditionally. CLAUDE.md #35 - audit logs should not be
 * casually deleted; a financial ledger is held to at least that standard.
 */
#[Fillable(['company_id', 'loan_id', 'type', 'amount', 'occurred_at', 'recorded_by_user_id', 'description'])]
class Transaction extends Model
{
    /** @use HasFactory<TransactionFactory> */
    use BelongsToCompany, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => TransactionType::class,
            'amount' => 'decimal:2',
            'occurred_at' => 'datetime',
        ];
    }

    public function save(array $options = []): bool
    {
        if ($this->exists) {
            throw new LedgerEntryIsImmutableException('Transactions are append-only and cannot be modified.');
        }

        return parent::save($options);
    }

    public function delete(): ?bool
    {
        throw new LedgerEntryIsImmutableException('Transactions are append-only and cannot be deleted.');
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

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }
}

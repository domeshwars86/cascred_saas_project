<?php

namespace App\Domains\Transaction\Actions;

use App\Domains\Loan\Models\Loan;
use App\Domains\Transaction\Models\Transaction;
use App\Enums\TransactionType;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * Thin, reusable ledger-entry creation - called by DisburseLoanAction and
 * RecordPaymentAction (within their own existing DB transactions, not a
 * new one here) so both money-movement events land in the same place with
 * the same shape, rather than each domain writing its own Transaction::
 * create() call with slightly different conventions.
 */
class RecordTransactionAction
{
    public function handle(
        Loan $loan,
        TransactionType $type,
        string $amount,
        Model $reference,
        CarbonImmutable $occurredAt,
        ?User $recordedBy = null,
        ?string $description = null,
    ): Transaction {
        $transaction = new Transaction([
            'company_id' => $loan->company_id,
            'loan_id' => $loan->id,
            'type' => $type,
            'amount' => $amount,
            'occurred_at' => $occurredAt,
            'recorded_by_user_id' => $recordedBy?->id,
            'description' => $description,
        ]);

        $transaction->reference()->associate($reference);
        $transaction->save();

        return $transaction;
    }
}

<?php

namespace Database\Factories;

use App\Domains\Loan\Models\Loan;
use App\Domains\Transaction\Models\Transaction;
use App\Enums\TransactionType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    protected $model = Transaction::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $loan = Loan::factory()->create();

        return [
            'company_id' => $loan->company_id,
            'loan_id' => $loan->id,
            'type' => TransactionType::Disbursement,
            'amount' => $loan->principal_amount,
            'reference_type' => Loan::class,
            'reference_id' => $loan->id,
            'occurred_at' => now(),
            'recorded_by_user_id' => null,
            'description' => null,
        ];
    }
}

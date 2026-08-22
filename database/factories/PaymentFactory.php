<?php

namespace Database\Factories;

use App\Domains\Loan\Models\Loan;
use App\Domains\Payment\Models\Payment;
use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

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
            'idempotency_key' => null,
            'amount' => '1000.00',
            'allocated_penalty' => '0.00',
            'allocated_interest' => '0.00',
            'allocated_principal' => '1000.00',
            'method' => PaymentMethod::Cash,
            'paid_at' => now(),
            'recorded_by_user_id' => null,
        ];
    }
}

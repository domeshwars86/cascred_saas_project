<?php

namespace Database\Factories;

use App\Domains\EMI\Models\EmiInstallment;
use App\Domains\Payment\Models\Payment;
use App\Domains\Payment\Models\PaymentAllocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentAllocation>
 */
class PaymentAllocationFactory extends Factory
{
    protected $model = PaymentAllocation::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $payment = Payment::factory()->create();
        $installment = EmiInstallment::factory()->create(['loan_id' => $payment->loan_id, 'company_id' => $payment->company_id]);

        return [
            'company_id' => $payment->company_id,
            'payment_id' => $payment->id,
            'emi_installment_id' => $installment->id,
            'allocated_penalty' => '0.00',
            'allocated_interest' => '100.00',
            'allocated_principal' => '900.00',
        ];
    }
}

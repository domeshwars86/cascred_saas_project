<?php

namespace Database\Factories;

use App\Domains\EMI\Models\EmiInstallment;
use App\Domains\Loan\Models\Loan;
use App\Enums\InstallmentStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmiInstallment>
 */
class EmiInstallmentFactory extends Factory
{
    protected $model = EmiInstallment::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // Same reasoning as CustomerFactory/LoanFactory: company_id must
        // match the loan's own company, so the loan is created eagerly
        // here rather than via an independent Model::factory() reference.
        $loan = Loan::factory()->create();

        return [
            'company_id' => $loan->company_id,
            'loan_id' => $loan->id,
            'installment_number' => 1,
            'due_date' => now()->addMonth(),
            'emi_amount' => '1000.00',
            'principal_component' => '900.00',
            'interest_component' => '100.00',
            'outstanding_principal_after' => '0.00',
            'status' => InstallmentStatus::Pending,
        ];
    }
}

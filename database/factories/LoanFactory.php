<?php

namespace Database\Factories;

use App\Domains\Branch\Models\Branch;
use App\Domains\Company\Models\Company;
use App\Domains\Customer\Models\Customer;
use App\Domains\Loan\Models\Loan;
use App\Enums\InterestMethod;
use App\Enums\LoanStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Loan>
 */
class LoanFactory extends Factory
{
    protected $model = Loan::class;

    /**
     * Define the model's default state.
     *
     * branch_id and customer_id are required and must belong to the same
     * company_id (same reasoning as CustomerFactory) - creating them
     * together here rather than via independent Model::factory() calls,
     * which would otherwise produce a mismatched trio when no explicit
     * ->for() override is given.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $company = Company::factory()->create();
        $branch = Branch::factory()->for($company)->create();
        $customer = Customer::factory()->for($company)->create(['branch_id' => $branch->id]);

        return [
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'loan_number' => 'LN-'.fake()->unique()->numberBetween(1, 999999),
            'principal_amount' => fake()->numberBetween(10000, 500000),
            'interest_rate' => fake()->randomFloat(2, 8, 24),
            'interest_method' => InterestMethod::ReducingBalance,
            'tenure_months' => fake()->randomElement([6, 12, 18, 24, 36]),
            'status' => LoanStatus::Pending,
        ];
    }
}

<?php

namespace Database\Factories;

use App\Domains\Branch\Models\Branch;
use App\Domains\Company\Models\Company;
use App\Domains\Customer\Models\Customer;
use App\Enums\CustomerStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // branch_id is required (unlike Employee's), so the default branch
        // must belong to the same company as the default company_id - two
        // independent Model::factory() calls would create unrelated
        // companies. Callers overriding via ->for($company) still take
        // precedence; this only matters for the fully-default case.
        $company = Company::factory()->create();

        return [
            'company_id' => $company->id,
            'branch_id' => Branch::factory()->for($company)->create()->id,
            'customer_code' => 'CUST-'.fake()->unique()->numberBetween(1, 999999),
            'name' => fake()->name(),
            'phone' => fake()->unique()->numerify('##########'),
            'status' => CustomerStatus::Active,
        ];
    }
}

<?php

namespace Database\Factories;

use App\Domains\Company\Models\Company;
use App\Domains\Settings\Models\CompanySetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CompanySetting>
 */
class CompanySettingFactory extends Factory
{
    protected $model = CompanySetting::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'default_interest_rate' => fake()->randomFloat(2, 8, 24),
            'default_tenure_months' => fake()->randomElement([6, 12, 18, 24, 36]),
            'min_loan_amount' => 5000,
            'max_loan_amount' => 500000,
        ];
    }
}

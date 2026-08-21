<?php

namespace Database\Factories;

use App\Domains\Company\Models\Company;
use App\Domains\Employee\Models\Employee;
use App\Enums\EmployeeStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    protected $model = Employee::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'company_id' => Company::factory(),
            'branch_id' => null,
            'employee_code' => 'EMP-'.fake()->unique()->numberBetween(1, 999999),
            'designation' => fake()->jobTitle(),
            'status' => EmployeeStatus::Active,
        ];
    }
}

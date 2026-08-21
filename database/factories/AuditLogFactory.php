<?php

namespace Database\Factories;

use App\Domains\Audit\Models\AuditLog;
use App\Domains\Company\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
{
    protected $model = AuditLog::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $company = Company::factory()->create();

        return [
            'company_id' => $company->id,
            'user_id' => User::factory()->create(['company_id' => $company->id])->id,
            'action' => 'loan.approve',
            'old_values' => ['status' => 'pending'],
            'new_values' => ['status' => 'approved'],
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Test Agent',
        ];
    }
}

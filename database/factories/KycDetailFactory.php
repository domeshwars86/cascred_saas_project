<?php

namespace Database\Factories;

use App\Domains\Customer\Models\Customer;
use App\Domains\KYC\Models\KycDetail;
use App\Enums\KycStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KycDetail>
 */
class KycDetailFactory extends Factory
{
    protected $model = KycDetail::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $customer = Customer::factory()->create();

        return [
            'company_id' => $customer->company_id,
            'customer_id' => $customer->id,
            // Realistically-shaped (5 letters, 4 digits, 1 letter), not a
            // real PAN - format-valid fake data for tests, same spirit as
            // fake()->name()/fake()->phone() elsewhere in this codebase.
            'pan_number' => strtoupper(fake()->lexify('?????')).fake()->numerify('####').strtoupper(fake()->lexify('?')),
            'aadhaar_number' => fake()->numerify('############'),
            'status' => KycStatus::Pending,
            'verified_by_user_id' => null,
            'verified_at' => null,
        ];
    }
}

<?php

namespace Database\Factories;

use App\Domains\Customer\Models\Customer;
use App\Domains\Customer\Models\CustomerAccount;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<CustomerAccount>
 */
class CustomerAccountFactory extends Factory
{
    protected $model = CustomerAccount::class;

    /**
     * Same "the current password being used by the factory" caching
     * UserFactory uses, so bulk-creating accounts in a test doesn't
     * re-hash 'password' for every single row.
     */
    protected static ?string $password;

    /**
     * company_id must match the linked Customer's own company - the
     * Customer is created eagerly here rather than via an independent
     * Model::factory() reference, same reasoning DocumentFactory/
     * LoanFactory give for their own parent-record coordination.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $customer = Customer::factory()->create();

        return [
            'company_id' => $customer->company_id,
            'customer_id' => $customer->id,
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'email_verified_at' => now(),
            'remember_token' => Str::random(10),
        ];
    }
}

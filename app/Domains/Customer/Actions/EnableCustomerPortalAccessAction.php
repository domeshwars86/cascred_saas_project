<?php

namespace App\Domains\Customer\Actions;

use App\Domains\Customer\Models\Customer;
use App\Domains\Customer\Models\CustomerAccount;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Staff-provisioned, not self-registration - a random visitor must never
 * be able to claim "I am borrower #452" by signing up themselves. Same
 * shape as CreateEmployeeAction: a random password nobody knows, then an
 * immediate password-reset link (Laravel's existing broker, scoped to
 * the 'customer_accounts' provider - see config/auth.php) so the
 * customer sets their own on first login.
 */
class EnableCustomerPortalAccessAction
{
    public function handle(Customer $customer, string $email): CustomerAccount
    {
        $account = CustomerAccount::create([
            'company_id' => $customer->company_id,
            'customer_id' => $customer->id,
            'email' => $email,
            'password' => Hash::make(Str::random(40)),
        ]);

        Password::broker('customer_accounts')->sendResetLink(['email' => $email]);

        return $account;
    }
}

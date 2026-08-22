<?php

namespace App\Domains\Customer\Policies;

use App\Domains\Customer\Models\Customer;
use App\Enums\Permission;
use App\Models\User;

/**
 * customer.create/update/delete have existed in the Permission enum since
 * the very first version - this is the first Policy to actually enforce
 * them; nothing had a Customer HTTP route until now.
 */
class CustomerPolicy
{
    public function create(User $user): bool
    {
        return $user->can(Permission::CustomerCreate->value);
    }

    public function update(User $user, Customer $customer): bool
    {
        return $user->can(Permission::CustomerUpdate->value) && $user->company_id === $customer->company_id;
    }

    public function delete(User $user, Customer $customer): bool
    {
        return $user->can(Permission::CustomerDelete->value) && $user->company_id === $customer->company_id;
    }
}

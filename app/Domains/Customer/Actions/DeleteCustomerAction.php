<?php

namespace App\Domains\Customer\Actions;

use App\Domains\Customer\Models\Customer;

/**
 * Soft delete only (Customer uses SoftDeletes) - reversible, and the
 * customer's loan history stays fully intact either way. No business
 * check against active loans before allowing this yet (e.g. blocking
 * deletion while a loan is still outstanding) - a reasonable future
 * refinement, not built speculatively here.
 */
class DeleteCustomerAction
{
    public function handle(Customer $customer): void
    {
        $customer->delete();
    }
}

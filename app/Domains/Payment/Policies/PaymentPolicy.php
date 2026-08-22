<?php

namespace App\Domains\Payment\Policies;

use App\Domains\Loan\Models\Loan;
use App\Enums\Permission;
use App\Models\User;

/**
 * create() takes the Loan a payment would be recorded against as an extra
 * argument - authorize('create', [Payment::class, $loan]) - since a
 * payment doesn't exist yet at the point this check happens; the company
 * match has to be against the Loan it would attach to instead.
 */
class PaymentPolicy
{
    public function create(User $user, Loan $loan): bool
    {
        return $user->can(Permission::PaymentCreate->value) && $user->company_id === $loan->company_id;
    }
}

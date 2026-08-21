<?php

namespace App\Domains\Loan\Policies;

use App\Domains\Loan\Models\Loan;
use App\Enums\Permission;
use App\Models\User;

/**
 * Defense in depth per CLAUDE.md #15/#16: permission alone doesn't stop
 * cross-company access, and company match alone doesn't stop an
 * under-privileged user acting on their own company's data. Both are
 * checked together for every sensitive action.
 *
 * Discovered automatically by Laravel's default policy guesser (Loan
 * lives at App\Domains\Loan\Models\Loan; the convention swaps \Models\
 * for \Policies\), no explicit registration needed.
 */
class LoanPolicy
{
    public function create(User $user): bool
    {
        return $user->can(Permission::LoanCreate->value);
    }

    public function approve(User $user, Loan $loan): bool
    {
        return $user->can(Permission::LoanApprove->value)
            && $user->company_id === $loan->company_id;
    }

    public function reject(User $user, Loan $loan): bool
    {
        return $user->can(Permission::LoanReject->value)
            && $user->company_id === $loan->company_id;
    }

    public function disburse(User $user, Loan $loan): bool
    {
        return $user->can(Permission::LoanDisburse->value)
            && $user->company_id === $loan->company_id;
    }
}

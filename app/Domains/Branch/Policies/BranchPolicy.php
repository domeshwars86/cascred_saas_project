<?php

namespace App\Domains\Branch\Policies;

use App\Domains\Branch\Models\Branch;
use App\Enums\Permission;
use App\Models\User;

/**
 * No viewAny/view methods: listing/viewing branches relies on
 * authentication + BelongsToCompany scoping alone, same as
 * LoanController's index/show - matching the established pattern rather
 * than introducing a second convention here.
 */
class BranchPolicy
{
    public function create(User $user): bool
    {
        return $user->can(Permission::BranchCreate->value);
    }

    public function update(User $user, Branch $branch): bool
    {
        return $user->can(Permission::BranchUpdate->value) && $user->company_id === $branch->company_id;
    }
}

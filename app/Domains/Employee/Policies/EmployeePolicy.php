<?php

namespace App\Domains\Employee\Policies;

use App\Domains\Employee\Models\Employee;
use App\Enums\Permission;
use App\Models\User;

class EmployeePolicy
{
    public function create(User $user): bool
    {
        return $user->can(Permission::EmployeeCreate->value);
    }

    public function update(User $user, Employee $employee): bool
    {
        return $user->can(Permission::EmployeeUpdate->value) && $user->company_id === $employee->company_id;
    }
}

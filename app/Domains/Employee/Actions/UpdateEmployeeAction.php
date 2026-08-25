<?php

namespace App\Domains\Employee\Actions;

use App\Domains\Employee\DTO\UpdateEmployeeDTO;
use App\Domains\Employee\Models\Employee;

/**
 * Deliberately scoped to the Employee record's own fields only
 * (designation, branch, status) - editing the linked User's name/email
 * or reassigning roles is a separate concern, not bundled into this
 * same form, to keep this step bounded.
 */
class UpdateEmployeeAction
{
    public function handle(Employee $employee, UpdateEmployeeDTO $dto): Employee
    {
        $employee->update([
            'designation' => $dto->designation,
            'branch_id' => $dto->branchId,
            'status' => $dto->status,
        ]);

        return $employee;
    }
}

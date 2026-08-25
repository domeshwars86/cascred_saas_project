<?php

namespace App\Domains\Employee\Actions;

use App\Domains\Employee\DTO\StoreEmployeeDTO;
use App\Domains\Employee\Models\Employee;
use App\Enums\EmployeeStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/**
 * This is the invitation flow referenced in User's own docblock
 * ("company_id... only assigned directly by trusted server-side code
 * (e.g. a future invitation flow)"). Creates the linked User account
 * too, not just the Employee record - without this, "add an employee"
 * would only be reachable for Users that already exist with a
 * company_id, and the only way to get one of those today is tinker.
 *
 * The new User gets a random password nobody knows and immediately
 * receives a password-reset link (Laravel's existing broker, not a new
 * mechanism) so they set their own on first login. MAIL_MAILER=log
 * locally, so that link currently lands in storage/logs/laravel.log,
 * not an inbox - a known, honest limitation until real mail is
 * configured, not silently glossed over.
 */
class CreateEmployeeAction
{
    public function handle(int $companyId, StoreEmployeeDTO $dto): Employee
    {
        return DB::transaction(function () use ($companyId, $dto) {
            $user = new User([
                'name' => $dto->name,
                'email' => $dto->email,
                'password' => Hash::make(Str::random(40)),
            ]);
            $user->company_id = $companyId;
            $user->save();

            $employee = Employee::create([
                'user_id' => $user->id,
                'company_id' => $companyId,
                'branch_id' => $dto->branchId,
                'employee_code' => $this->uniqueEmployeeCode($companyId),
                'designation' => $dto->designation,
                'status' => EmployeeStatus::Active,
            ]);

            if ($dto->roleId !== null) {
                $role = Role::where('id', $dto->roleId)->where('company_id', $companyId)->first();

                if ($role !== null) {
                    $user->assignRole($role);
                }
            }

            Password::sendResetLink(['email' => $user->email]);

            return $employee;
        });
    }

    private function uniqueEmployeeCode(int $companyId): string
    {
        do {
            $code = 'EMP-'.strtoupper(Str::random(6));
        } while (Employee::where('company_id', $companyId)->where('employee_code', $code)->exists());

        return $code;
    }
}

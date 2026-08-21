<?php

namespace App\Domains\Employee\Models;

use App\Domains\Branch\Models\Branch;
use App\Domains\Company\Models\Company;
use App\Domains\Shared\Models\Concerns\BelongsToCompany;
use App\Enums\EmployeeStatus;
use App\Models\User;
use Database\Factories\EmployeeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * An Employee is the HR/staff profile for a User within a Company - distinct
 * from User itself, which is only the login/authentication identity.
 * "designation" is a display job title, not an authorization concept; RBAC
 * roles (App\Enums\Permission, seeded via SeedDefaultRolesForCompanyAction)
 * are assigned separately on the underlying User.
 *
 * branch_id is nullable: HQ/admin staff may not be tied to a single branch.
 * Whether a given branch_id actually belongs to this Employee's company_id
 * is a validation-layer concern (Form Request/Action), not enforced here -
 * deferred until the actual create-Employee flow is built.
 */
#[Fillable(['user_id', 'company_id', 'branch_id', 'employee_code', 'designation', 'status'])]
class Employee extends Model
{
    /** @use HasFactory<EmployeeFactory> */
    use BelongsToCompany, HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => EmployeeStatus::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}

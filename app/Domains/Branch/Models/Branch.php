<?php

namespace App\Domains\Branch\Models;

use App\Domains\Company\Models\Company;
use App\Domains\Customer\Models\Customer;
use App\Domains\Employee\Models\Employee;
use App\Domains\Loan\Models\Loan;
use App\Domains\Shared\Models\Concerns\BelongsToCompany;
use App\Enums\BranchStatus;
use Database\Factories\BranchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A Branch is a physical or operational location of a Company. Employees,
 * Customers, and Loans will scope down to a Branch as those domains land.
 *
 * The first real (non-fixture) consumer of BelongsToCompany: queries are
 * automatically scoped to the current company, and company_id is
 * auto-filled on create when not given explicitly.
 */
#[Fillable(['company_id', 'name', 'slug', 'status'])]
class Branch extends Model
{
    /** @use HasFactory<BranchFactory> */
    use BelongsToCompany, HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => BranchStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @return HasMany<Employee, $this>
     */
    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    /**
     * @return HasMany<Customer, $this>
     */
    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    /**
     * @return HasMany<Loan, $this>
     */
    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }
}

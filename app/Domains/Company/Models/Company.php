<?php

namespace App\Domains\Company\Models;

use App\Domains\Branch\Models\Branch;
use App\Domains\Customer\Models\Customer;
use App\Domains\Employee\Models\Employee;
use App\Domains\Loan\Models\Loan;
use App\Domains\Settings\Models\CompanySetting;
use App\Domains\Shared\Models\Tenant;
use App\Enums\CompanyStatus;
use App\Models\User;
use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A Company is a single lending business (an NBFC, microfinance institution,
 * gold loan company, etc.) operating under a Tenant's subscription. Branches,
 * Employees, Customers, and Loans all ultimately scope down to a Company.
 */
#[Fillable(['tenant_id', 'name', 'slug', 'status'])]
class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => CompanyStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @return HasMany<Branch, $this>
     */
    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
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

    /**
     * @return HasOne<CompanySetting, $this>
     */
    public function setting(): HasOne
    {
        return $this->hasOne(CompanySetting::class);
    }
}

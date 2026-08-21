<?php

namespace App\Domains\Loan\Models;

use App\Domains\Branch\Models\Branch;
use App\Domains\Company\Models\Company;
use App\Domains\Customer\Models\Customer;
use App\Domains\EMI\Models\EmiInstallment;
use App\Domains\Payment\Models\Payment;
use App\Domains\Shared\Models\Concerns\BelongsToCompany;
use App\Domains\Transaction\Models\Transaction;
use App\Enums\InterestMethod;
use App\Enums\LoanStatus;
use App\Models\User;
use Database\Factories\LoanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A Loan is the core lending record: an amount lent to a Customer at a
 * Branch, on terms defined by CLAUDE.md #18's confirmed design
 * (docs/domains/loan-emi-calculation.md). This is the loan's identity and
 * status workflow only - EMI schedule generation (applying the formula in
 * that doc to real numbers) is the separate EMI domain, built next.
 *
 * Status transition validation (e.g. rejecting an already-disbursed loan)
 * deliberately does not live here - that's ApproveLoanAction/
 * RejectLoanAction/DisburseLoanAction per CLAUDE.md #27, not built yet
 * since there's no controller/route driving the workflow.
 */
#[Fillable([
    'company_id', 'branch_id', 'customer_id', 'loan_number',
    'principal_amount', 'interest_rate', 'interest_method', 'tenure_months',
    'status', 'approved_by_user_id', 'approved_at', 'disbursed_at', 'closed_at',
])]
class Loan extends Model
{
    /** @use HasFactory<LoanFactory> */
    use BelongsToCompany, HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'principal_amount' => 'decimal:2',
            'interest_rate' => 'decimal:2',
            'interest_method' => InterestMethod::class,
            'status' => LoanStatus::class,
            'approved_at' => 'datetime',
            'disbursed_at' => 'datetime',
            'closed_at' => 'datetime',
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
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_user_id');
    }

    /**
     * @return HasMany<EmiInstallment, $this>
     */
    public function installments(): HasMany
    {
        return $this->hasMany(EmiInstallment::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * @return HasMany<Transaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }
}

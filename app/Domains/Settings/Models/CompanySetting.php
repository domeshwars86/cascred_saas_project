<?php

namespace App\Domains\Settings\Models;

use App\Domains\Company\Models\Company;
use App\Domains\Shared\Models\Concerns\BelongsToCompany;
use Database\Factories\CompanySettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Company-level configuration for the Loan workflow: a default interest
 * rate/tenure to pre-fill the loan creation form with, and a min/max
 * loan amount the form's validation actually enforces. One row per
 * Company, created lazily the first time an Admin visits the settings
 * page (see UpdateCompanySettingAction) - no row existing yet means "no
 * defaults, no bounds", not zero.
 *
 * Deliberately scoped to loan-creation defaults only, not a general
 * key-value settings bag - CLAUDE.md #7 warns against introducing
 * abstractions (a generic settings store) ahead of an actual need. Grows
 * additional typed columns if/when another domain has a real per-company
 * default to hold, not speculatively.
 */
#[Fillable(['company_id', 'default_interest_rate', 'default_tenure_months', 'min_loan_amount', 'max_loan_amount'])]
class CompanySetting extends Model
{
    /** @use HasFactory<CompanySettingFactory> */
    use BelongsToCompany, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'default_interest_rate' => 'decimal:2',
            'default_tenure_months' => 'integer',
            'min_loan_amount' => 'decimal:2',
            'max_loan_amount' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}

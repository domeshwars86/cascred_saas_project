<?php

namespace App\Domains\Customer\Models;

use App\Domains\Branch\Models\Branch;
use App\Domains\Company\Models\Company;
use App\Domains\Document\Models\Document;
use App\Domains\KYC\Models\KycDetail;
use App\Domains\Loan\Models\Loan;
use App\Domains\Shared\Models\Concerns\BelongsToCompany;
use App\Enums\CustomerStatus;
use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A Customer is a borrower registered under a Company, always at a specific
 * Branch (unlike Employee, where branch_id is optional for HQ staff -
 * customers are onboarded locally, and branch-level attribution is needed
 * for CLAUDE.md #48's "Branch Performance" dashboard requirement).
 *
 * Deliberately minimal: no KYC document FILE contents live on this model
 * itself - uploaded files (scanned PAN/Aadhaar images, photos) are the
 * separate "Document" domain per CLAUDE.md #10, with its own security
 * requirements (private storage, secure download authorization). KYC
 * identity DATA (PAN/Aadhaar numbers, verification status) lives in the
 * related KycDetail.
 */
#[Fillable(['company_id', 'branch_id', 'customer_code', 'name', 'phone', 'status'])]
class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use BelongsToCompany, HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => CustomerStatus::class,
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
     * @return HasMany<Loan, $this>
     */
    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    /**
     * @return HasOne<KycDetail, $this>
     */
    public function kycDetail(): HasOne
    {
        return $this->hasOne(KycDetail::class);
    }

    /**
     * @return HasMany<Document, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    /**
     * Null until staff explicitly grants portal access
     * (EnableCustomerPortalAccessAction) - not every Customer has one.
     *
     * @return HasOne<CustomerAccount, $this>
     */
    public function portalAccount(): HasOne
    {
        return $this->hasOne(CustomerAccount::class);
    }
}

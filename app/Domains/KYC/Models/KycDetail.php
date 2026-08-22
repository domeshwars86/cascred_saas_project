<?php

namespace App\Domains\KYC\Models;

use App\Domains\Company\Models\Company;
use App\Domains\Customer\Models\Customer;
use App\Domains\Shared\Models\Concerns\BelongsToCompany;
use App\Enums\KycStatus;
use App\Models\User;
use Database\Factories\KycDetailFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Identity verification data for a Customer - PAN/Aadhaar numbers and
 * verification status. Deliberately does NOT hold uploaded document
 * files (scanned PAN/Aadhaar images, photos): CLAUDE.md #10 lists
 * "Document" and "KYC" as separate domains, so file storage (with its
 * own security requirements - private disk, secure download
 * authorization) belongs there, not bolted onto this record. Only
 * PAN/Aadhaar are captured for now - Passport/Driving License from #36's
 * list are deferred until a real need, not built speculatively.
 *
 * pan_number/aadhaar_number use Laravel's `encrypted` cast (encrypted at
 * rest in the DB, transparently decrypted on access) and are excluded
 * from array/JSON serialization via #[Hidden(...)] - the same reasoning
 * #34 gives for never logging passwords/tokens applies here: accessing
 * $detail->pan_number directly is fine, but $detail->toArray() or an
 * accidental Log::info($detail) must not leak the decrypted value.
 */
#[Fillable(['company_id', 'customer_id', 'pan_number', 'aadhaar_number', 'status', 'verified_by_user_id', 'verified_at'])]
#[Hidden(['pan_number', 'aadhaar_number'])]
class KycDetail extends Model
{
    /** @use HasFactory<KycDetailFactory> */
    use BelongsToCompany, HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pan_number' => 'encrypted',
            'aadhaar_number' => 'encrypted',
            'status' => KycStatus::class,
            'verified_at' => 'datetime',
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
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_user_id');
    }

    /**
     * Last 4 characters visible, the rest masked - #36's "masking in
     * UI/logs" requirement. Deliberately a named method, not the raw
     * attribute, so a view/report has to opt into showing even the
     * masked form rather than getting it automatically.
     */
    public function maskedPanNumber(): ?string
    {
        return $this->mask($this->pan_number);
    }

    public function maskedAadhaarNumber(): ?string
    {
        return $this->mask($this->aadhaar_number);
    }

    private function mask(?string $value): ?string
    {
        if ($value === null || strlen($value) <= 4) {
            return $value;
        }

        $visible = substr($value, -4);

        return str_repeat('X', strlen($value) - 4).$visible;
    }
}

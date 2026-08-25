<?php

namespace App\Domains\Document\Models;

use App\Domains\Company\Models\Company;
use App\Domains\Customer\Models\Customer;
use App\Domains\Shared\Models\Concerns\BelongsToCompany;
use App\Enums\DocumentType;
use App\Models\User;
use Database\Factories\DocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Metadata for an uploaded KYC/identity document (scanned PAN/Aadhaar,
 * photograph, ...) - the file itself lives on the private "local" disk at
 * disk_path, never a publicly reachable URL, per CLAUDE.md #36. This is
 * the separate "Document" domain #10 lists apart from "KYC": KycDetail
 * holds structured identity DATA (PAN/Aadhaar numbers), this holds the
 * uploaded FILES backing that data.
 *
 * disk_path is hidden from serialization for the same reason KycDetail
 * hides pan_number/aadhaar_number - it is an internal storage location,
 * not something a view or API response should ever need to expose
 * directly. Downloads go through DocumentController::download(), which
 * authorizes first and then streams the file - never a raw path/URL.
 */
#[Fillable(['company_id', 'customer_id', 'uploaded_by_user_id', 'type', 'original_filename', 'disk_path', 'mime_type', 'size_bytes'])]
#[Hidden(['disk_path'])]
class Document extends Model
{
    /** @use HasFactory<DocumentFactory> */
    use BelongsToCompany, HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => DocumentType::class,
            'size_bytes' => 'integer',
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
    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_user_id');
    }
}

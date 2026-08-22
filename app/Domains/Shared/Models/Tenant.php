<?php

namespace App\Domains\Shared\Models;

use App\Domains\Company\Models\Company;
use App\Enums\TenantStatus;
use Database\Factories\TenantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A Tenant is the top-level SaaS subscriber account. A single Tenant may own
 * multiple Companies (e.g. a group running several lending brands under one
 * subscription). Every other tenant-aware domain ultimately scopes down from
 * this model, which is why it lives under Domains/Shared rather than under
 * any single business domain.
 */
#[Fillable(['name', 'slug', 'status'])]
class Tenant extends Model
{
    /** @use HasFactory<TenantFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TenantStatus::class,
        ];
    }

    /**
     * @return HasMany<Company, $this>
     */
    public function companies(): HasMany
    {
        return $this->hasMany(Company::class);
    }
}

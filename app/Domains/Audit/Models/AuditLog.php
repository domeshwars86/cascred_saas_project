<?php

namespace App\Domains\Audit\Models;

use App\Domains\Audit\Exceptions\AuditLogIsImmutableException;
use App\Domains\Shared\Models\Concerns\BelongsToCompany;
use App\Models\User;
use Database\Factories\AuditLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Per CLAUDE.md #35's exact field list: user, company, action, entity,
 * entity id, old values, new values, IP, user agent, timestamp. (Tenant/
 * branch aren't separate columns here - company_id already identifies
 * the tenant via company.tenant_id, and not every audited action is
 * branch-specific; add branch_id if a real need for branch-level
 * filtering shows up.)
 *
 * Immutable once created, same contract as Transaction: save() throws on
 * an existing row, delete() throws unconditionally.
 */
#[Fillable(['company_id', 'user_id', 'action', 'old_values', 'new_values', 'ip_address', 'user_agent'])]
class AuditLog extends Model
{
    /** @use HasFactory<AuditLogFactory> */
    use BelongsToCompany, HasFactory;

    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
        ];
    }

    public function save(array $options = []): bool
    {
        if ($this->exists) {
            throw new AuditLogIsImmutableException('Audit logs are append-only and cannot be modified.');
        }

        return parent::save($options);
    }

    public function delete(): ?bool
    {
        throw new AuditLogIsImmutableException('Audit logs are append-only and cannot be deleted.');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }
}

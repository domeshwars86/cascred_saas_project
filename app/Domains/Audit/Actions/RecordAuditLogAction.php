<?php

namespace App\Domains\Audit\Actions;

use App\Domains\Audit\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Deliberately NOT wired in automatically for every model change (e.g. via
 * a model observer watching all updates) - CLAUDE.md #16's reasoning
 * against blanket automatic global scopes applies equally here: an
 * automatic "log everything" observer would also capture meaningless
 * noise (factory-created test fixtures, incidental attribute touches)
 * and blur what the audit trail is actually for. Called explicitly at
 * meaningful business events instead, the same way RecordTransactionAction
 * is - visible in each call site, not implicit.
 *
 * Kept decoupled from HTTP (no Request dependency) so it's callable from
 * console commands and queued jobs too, not just controllers - ip/
 * userAgent are the caller's responsibility to supply when available.
 */
class RecordAuditLogAction
{
    public function handle(
        int $companyId,
        ?User $user,
        string $action,
        Model $auditable,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $ipAddress = null,
        ?string $userAgent = null,
    ): AuditLog {
        $log = new AuditLog([
            'company_id' => $companyId,
            'user_id' => $user?->id,
            'action' => $action,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
        ]);

        $log->auditable()->associate($auditable);
        $log->save();

        return $log;
    }
}

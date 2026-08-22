<?php

namespace App\Domains\Backup\Models;

use App\Enums\BackupStatus;
use Database\Factories\BackupLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A record of one full-database backup attempt (started, succeeded,
 * failed with why). Deliberately NOT BelongsToCompany: CasCred's
 * multi-tenant isolation is enforced by company_id columns inside a
 * single shared MySQL database (CLAUDE.md #16), not separate databases
 * per tenant - so a "backup" is inherently a platform-wide snapshot of
 * every company at once, and scoping this log to one company would
 * misrepresent what it actually captured. See RunDatabaseBackupAction
 * and BackupRunCommand for why this stays a console-only concern.
 */
#[Fillable(['type', 'status', 'disk', 'disk_path', 'size_bytes', 'triggered_by', 'started_at', 'completed_at', 'error_message'])]
class BackupLog extends Model
{
    /** @use HasFactory<BackupLogFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => BackupStatus::class,
            'size_bytes' => 'integer',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }
}

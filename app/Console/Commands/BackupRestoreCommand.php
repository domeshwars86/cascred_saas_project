<?php

namespace App\Console\Commands;

use App\Domains\Backup\Actions\RestoreDatabaseBackupAction;
use App\Domains\Backup\Exceptions\BackupNotRestorableException;
use App\Domains\Backup\Models\BackupLog;
use Illuminate\Console\Command;

/**
 * DESTRUCTIVE and platform-wide: restoring overwrites every company's
 * data in the shared database at once, with no way to scope the blast
 * radius to a single tenant (see RestoreDatabaseBackupAction's
 * docblock). --force (or an explicit interactive confirmation) is
 * required precisely because there is no undo - this command is never
 * reachable from a web route or permission check, only from whoever has
 * console/deploy access to the server itself.
 */
class BackupRestoreCommand extends Command
{
    protected $signature = 'backup:restore {backup_log_id : The id of the backup_logs row to restore} {--force : Skip the confirmation prompt}';

    protected $description = "Restore a full database backup - overwrites EVERY company's data in the shared database";

    public function handle(RestoreDatabaseBackupAction $action): int
    {
        $backupLog = BackupLog::find((int) $this->argument('backup_log_id'));

        if ($backupLog === null) {
            $this->error('No backup found with that id.');

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm(
            "This will OVERWRITE EVERY COMPANY's data with backup #{$backupLog->id} from {$backupLog->completed_at}. Continue?",
            false
        )) {
            $this->warn('Restore cancelled.');

            return self::FAILURE;
        }

        $this->info("Restoring backup #{$backupLog->id}...");

        try {
            $action->handle($backupLog);
        } catch (BackupNotRestorableException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Restore completed.');

        return self::SUCCESS;
    }
}

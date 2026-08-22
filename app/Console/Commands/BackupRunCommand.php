<?php

namespace App\Console\Commands;

use App\Domains\Backup\Actions\RunDatabaseBackupAction;
use App\Enums\BackupStatus;
use Illuminate\Console\Command;

/**
 * Platform-level only, by design: a full mysqldump of the entire shared
 * database covers every company at once (RunDatabaseBackupAction's
 * docblock explains why). Intended to run on a schedule (cron / Windows
 * Task Scheduler) or be triggered manually by whoever operates the
 * deployment - deliberately NOT exposed through any web route or
 * permission, since no single company's Admin should be able to trigger
 * (let alone restore) a snapshot of every other company's data.
 */
class BackupRunCommand extends Command
{
    protected $signature = 'backup:run';

    protected $description = 'Create a full database backup (mysqldump) and record it in backup_logs';

    public function handle(RunDatabaseBackupAction $action): int
    {
        $this->info('Starting database backup...');

        $backupLog = $action->handle();

        if ($backupLog->status === BackupStatus::Success) {
            $this->info("Backup #{$backupLog->id} completed: {$backupLog->disk_path} ({$backupLog->size_bytes} bytes).");

            return self::SUCCESS;
        }

        $this->error("Backup #{$backupLog->id} failed: {$backupLog->error_message}");

        return self::FAILURE;
    }
}

<?php

namespace App\Domains\Backup\Actions;

use App\Domains\Backup\Exceptions\BackupNotRestorableException;
use App\Domains\Backup\Models\BackupLog;
use App\Enums\BackupStatus;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Restores a full-database dump created by RunDatabaseBackupAction.
 * DESTRUCTIVE and platform-wide: every table in the target database is
 * overwritten by whatever the dump file contains - there is no "restore
 * just my company's rows" option in a shared single-database schema (see
 * BackupLog's docblock). Only ever invoked from BackupRestoreCommand's
 * --force-gated console prompt, never a web route.
 */
class RestoreDatabaseBackupAction
{
    public function handle(BackupLog $backupLog, string $connection = 'mysql'): void
    {
        if ($backupLog->status !== BackupStatus::Success || $backupLog->disk_path === null) {
            throw new BackupNotRestorableException(
                "Backup #{$backupLog->id} is not restorable (status: {$backupLog->status->value})."
            );
        }

        if (! Storage::disk($backupLog->disk)->exists($backupLog->disk_path)) {
            throw new BackupNotRestorableException(
                "Backup #{$backupLog->id}'s file is missing from disk '{$backupLog->disk}'."
            );
        }

        $config = Config::get("database.connections.{$connection}", []);

        if (($config['driver'] ?? null) !== 'mysql') {
            throw new RuntimeException(
                "RestoreDatabaseBackupAction only supports the 'mysql' driver - connection '{$connection}' uses '".($config['driver'] ?? 'unknown')."'."
            );
        }

        $handle = fopen(Storage::disk($backupLog->disk)->path($backupLog->disk_path), 'r');

        try {
            $result = Process::timeout(600)
                ->env(empty($config['password']) ? [] : ['MYSQL_PWD' => $config['password']])
                ->input($handle)
                ->run([
                    'mysql',
                    '--host='.$config['host'],
                    '--port='.$config['port'],
                    '--user='.$config['username'],
                    $config['database'],
                ]);
        } finally {
            if (is_resource($handle)) {
                fclose($handle);
            }
        }

        if (! $result->successful()) {
            throw new RuntimeException("mysql restore exited with code {$result->exitCode()}: {$result->errorOutput()}");
        }
    }
}

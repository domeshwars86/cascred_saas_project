<?php

namespace App\Domains\Backup\Actions;

use App\Domains\Backup\Models\BackupLog;
use App\Enums\BackupStatus;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Full-database backup via mysqldump - platform-level, not company-scoped.
 * CasCred's tenant isolation is enforced by company_id columns inside a
 * single shared MySQL database (CLAUDE.md #16), not separate databases
 * per tenant, so there is no such thing as "one company's backup" at
 * this layer: a dump of the database necessarily contains every
 * company's data at once. Only ever invoked from BackupRunCommand
 * (console), never a web route - see that command's docblock.
 *
 * The password is passed via the MYSQL_PWD environment variable rather
 * than a --password= CLI argument, so it never appears in the process's
 * argv (visible to anything that can list running processes) - CLAUDE.md
 * #34's "never log passwords" reasoning applied to process invocation,
 * not just log lines.
 */
class RunDatabaseBackupAction
{
    public function handle(string $connection = 'mysql', string $disk = 'local', string $triggeredBy = 'console'): BackupLog
    {
        $config = $this->mysqlConfig($connection);

        $backupLog = BackupLog::create([
            'type' => 'full',
            'status' => BackupStatus::Running,
            'disk' => $disk,
            'triggered_by' => $triggeredBy,
            'started_at' => now(),
        ]);

        $relativePath = 'backups/'.now()->format('Y-m-d_His').'-'.$backupLog->id.'.sql';
        Storage::disk($disk)->makeDirectory('backups');
        $fullPath = Storage::disk($disk)->path($relativePath);

        // mysqldump output can run from megabytes to gigabytes - streamed
        // straight to a real filesystem path as it's produced, never
        // buffered fully into PHP memory via Storage::put().
        $handle = fopen($fullPath, 'w');

        try {
            $result = Process::timeout(600)
                ->env($this->credentialsEnv($config))
                ->run([
                    'mysqldump',
                    '--host='.$config['host'],
                    '--port='.$config['port'],
                    '--user='.$config['username'],
                    '--single-transaction',
                    '--routines',
                    $config['database'],
                ], function (string $type, string $buffer) use ($handle) {
                    if ($type === 'out') {
                        fwrite($handle, $buffer);
                    }
                });

            fclose($handle);

            if (! $result->successful()) {
                throw new RuntimeException("mysqldump exited with code {$result->exitCode()}: {$result->errorOutput()}");
            }

            $backupLog->update([
                'status' => BackupStatus::Success,
                'disk_path' => $relativePath,
                'size_bytes' => Storage::disk($disk)->size($relativePath),
                'completed_at' => now(),
            ]);
        } catch (Throwable $e) {
            if (is_resource($handle)) {
                fclose($handle);
            }
            Storage::disk($disk)->delete($relativePath);

            $backupLog->update([
                'status' => BackupStatus::Failed,
                'error_message' => $e->getMessage(),
                'completed_at' => now(),
            ]);
        }

        return $backupLog->fresh();
    }

    /**
     * @return array<string, mixed>
     */
    private function mysqlConfig(string $connection): array
    {
        $config = Config::get("database.connections.{$connection}", []);

        if (($config['driver'] ?? null) !== 'mysql') {
            throw new RuntimeException(
                "RunDatabaseBackupAction only supports the 'mysql' driver - connection '{$connection}' uses '".($config['driver'] ?? 'unknown')."'."
            );
        }

        return $config;
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<string, string>
     */
    private function credentialsEnv(array $config): array
    {
        return empty($config['password']) ? [] : ['MYSQL_PWD' => $config['password']];
    }
}

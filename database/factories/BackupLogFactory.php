<?php

namespace Database\Factories;

use App\Domains\Backup\Models\BackupLog;
use App\Enums\BackupStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BackupLog>
 */
class BackupLogFactory extends Factory
{
    protected $model = BackupLog::class;

    /**
     * disk_path points at a filename that was never actually written -
     * fine for tests asserting against BackupLog rows/command output;
     * anything exercising a real restore uses RunDatabaseBackupAction
     * against a real database instead, same reasoning DocumentFactory
     * gives for its placeholder disk_path.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => 'full',
            'status' => BackupStatus::Success,
            'disk' => 'local',
            'disk_path' => 'backups/'.fake()->uuid().'.sql',
            'size_bytes' => fake()->numberBetween(1024, 10 * 1024 * 1024),
            'triggered_by' => 'console',
            'started_at' => now()->subMinute(),
            'completed_at' => now(),
        ];
    }
}

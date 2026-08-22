<?php

namespace Tests\Feature;

use App\Domains\Backup\Actions\RestoreDatabaseBackupAction;
use App\Domains\Backup\Actions\RunDatabaseBackupAction;
use App\Domains\Backup\Exceptions\BackupNotRestorableException;
use App\Domains\Backup\Models\BackupLog;
use App\Enums\BackupStatus;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;
use Tests\TestCase;
use Throwable;

/**
 * CLAUDE.md #53: "A backup that cannot be restored is not considered a
 * reliable backup." The whole rest of this suite runs against the
 * sqlite in-memory connection (see phpunit.xml), but a fake backup
 * against a fake database would only prove the command runs, not that a
 * real mysqldump/mysql round-trip actually preserves data - so this
 * test deliberately talks to a real, disposable MySQL database
 * (cascred_backup_test) instead, created and dropped entirely within
 * this test. It never touches the real development "cascred" database.
 *
 * Skips itself (rather than failing) when mysqldump/mysql aren't on
 * PATH or no MySQL server is reachable, so this suite still runs
 * somewhere without a local MySQL install - CI environments included.
 */
class BackupWorkflowTest extends TestCase
{
    private const TEST_DATABASE = 'cascred_backup_test';

    private ?string $originalMysqlDatabase = null;

    protected function setUp(): void
    {
        parent::setUp();

        if (! $this->mysqlToolsAvailable()) {
            $this->markTestSkipped('mysqldump/mysql executables are not available on PATH.');
        }

        $this->originalMysqlDatabase = Config::get('database.connections.mysql.database');

        try {
            // phpunit.xml globally overrides DB_DATABASE to ":memory:" (for
            // the sqlite connection the rest of this suite uses) - since
            // config/database.php's "mysql" connection also reads
            // env('DB_DATABASE'), it inherits that same nonsense value
            // before this test overrides it below. Connecting straight to
            // cascred_backup_test would fail (MySQL selects the database on
            // connect, and it doesn't exist yet) - "information_schema" is
            // used as a throwaway, always-present database purely to run
            // the CREATE DATABASE statement from.
            Config::set('database.connections.mysql.database', 'information_schema');
            DB::purge('mysql');
            DB::connection('mysql')->statement('DROP DATABASE IF EXISTS `'.self::TEST_DATABASE.'`');
            DB::connection('mysql')->statement('CREATE DATABASE `'.self::TEST_DATABASE.'`');
        } catch (Throwable $e) {
            $this->markTestSkipped('No reachable MySQL server for the "mysql" connection: '.$e->getMessage());
        }

        Config::set('database.connections.mysql.database', self::TEST_DATABASE);
        DB::purge('mysql');

        Artisan::call('migrate', ['--database' => 'mysql', '--force' => true]);

        // BackupLog itself is written through Eloquent's default connection
        // (sqlite in-memory here, per phpunit.xml) - in production that
        // connection IS "mysql" (DB_CONNECTION=mysql), so this split only
        // exists because of how this test suite is configured, not because
        // RunDatabaseBackupAction treats bookkeeping and the actual
        // mysqldump target differently. Migrate it too so BackupLog::create()
        // has somewhere to write.
        Artisan::call('migrate', ['--force' => true]);

        Storage::fake('local');
    }

    protected function tearDown(): void
    {
        if ($this->originalMysqlDatabase !== null) {
            DB::purge('mysql');
            DB::connection('mysql')->statement('DROP DATABASE IF EXISTS `'.self::TEST_DATABASE.'`');

            Config::set('database.connections.mysql.database', $this->originalMysqlDatabase);
            DB::purge('mysql');
        }

        parent::tearDown();
    }

    private function mysqlToolsAvailable(): bool
    {
        $finder = new ExecutableFinder;

        return $finder->find('mysqldump') !== null && $finder->find('mysql') !== null;
    }

    public function test_a_backup_can_be_created_and_the_data_fully_restored_after_being_lost(): void
    {
        DB::connection('mysql')->table('tenants')->insert([
            'name' => 'Acme Lending',
            'slug' => 'acme-lending',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $backupLog = app(RunDatabaseBackupAction::class)->handle();

        $this->assertSame(BackupStatus::Success, $backupLog->status);
        $this->assertNotNull($backupLog->disk_path);
        Storage::disk('local')->assertExists($backupLog->disk_path);
        $this->assertGreaterThan(0, $backupLog->size_bytes);

        // Simulate real data loss.
        DB::connection('mysql')->table('tenants')->delete();
        $this->assertSame(0, DB::connection('mysql')->table('tenants')->count());

        app(RestoreDatabaseBackupAction::class)->handle($backupLog);

        $this->assertDatabaseHas('tenants', ['slug' => 'acme-lending'], 'mysql');
    }

    public function test_the_backup_run_command_records_a_successful_backup(): void
    {
        $this->artisan('backup:run')->assertSuccessful();

        $this->assertSame(1, BackupLog::count());
        $this->assertSame(BackupStatus::Success, BackupLog::first()->status);
    }

    public function test_the_restore_command_is_cancelled_without_confirmation_or_force(): void
    {
        $backupLog = app(RunDatabaseBackupAction::class)->handle();

        $this->artisan('backup:restore', ['backup_log_id' => $backupLog->id])
            ->expectsConfirmation(
                "This will OVERWRITE EVERY COMPANY's data with backup #{$backupLog->id} from {$backupLog->completed_at}. Continue?",
                'no'
            )
            ->assertFailed();
    }

    public function test_the_restore_command_succeeds_with_force(): void
    {
        DB::connection('mysql')->table('tenants')->insert([
            'name' => 'Acme Lending', 'slug' => 'acme-lending', 'status' => 'active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $backupLog = app(RunDatabaseBackupAction::class)->handle();
        DB::connection('mysql')->table('tenants')->delete();

        $this->artisan('backup:restore', ['backup_log_id' => $backupLog->id, '--force' => true])
            ->assertSuccessful();

        $this->assertDatabaseHas('tenants', ['slug' => 'acme-lending'], 'mysql');
    }

    public function test_restoring_a_backup_that_never_succeeded_is_refused(): void
    {
        $backupLog = BackupLog::factory()->create(['status' => BackupStatus::Failed]);

        $this->expectException(BackupNotRestorableException::class);

        app(RestoreDatabaseBackupAction::class)->handle($backupLog);
    }

    public function test_restoring_a_backup_whose_file_is_missing_is_refused(): void
    {
        $backupLog = BackupLog::factory()->create([
            'status' => BackupStatus::Success,
            'disk' => 'local',
            'disk_path' => 'backups/does-not-exist.sql',
        ]);

        $this->expectException(BackupNotRestorableException::class);

        app(RestoreDatabaseBackupAction::class)->handle($backupLog);
    }

    public function test_backing_up_a_non_mysql_connection_is_refused(): void
    {
        $this->expectException(RuntimeException::class);

        app(RunDatabaseBackupAction::class)->handle(connection: 'sqlite');
    }
}

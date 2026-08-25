<?php

namespace App\Console\Commands;

use App\Domains\Company\Models\Company;
use Database\Seeders\PermissionSeeder;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Whenever App\Enums\Permission grows (as it did across the Branch and
 * Employee CRUD commits - branch.create/update, employee.create/update
 * were added after several companies' "Admin" roles already existed),
 * existing companies do NOT automatically get the new permissions.
 * Spatie roles are a fixed snapshot captured by syncPermissions() at
 * whatever moment it was called (SeedDefaultRolesForCompanyAction, at
 * company-creation time) - not a live "all current permissions"
 * relationship that updates itself as the enum grows.
 *
 * Run this after adding a new Permission case, or on a schedule, to
 * bring every company's "Admin" role back up to date. Non-Admin roles
 * (Branch Manager, ...) are intentionally left alone - their permission
 * sets are a deliberate business choice, not "give them everything new."
 */
class SyncPermissionsCommand extends Command
{
    protected $signature = 'permissions:sync';

    protected $description = 'Ensure every App\Enums\Permission case exists as a row, and every company\'s Admin role has all current permissions';

    public function handle(): int
    {
        (new PermissionSeeder)->run();
        $this->info('Permission rows are up to date.');

        $updated = 0;

        Company::withoutGlobalScopes()->each(function (Company $company) use (&$updated) {
            $adminRole = Role::where('company_id', $company->id)->where('name', 'Admin')->first();

            if ($adminRole === null) {
                return;
            }

            $adminRole->syncPermissions(
                Permission::where('guard_name', 'web')->get()
            );

            $updated++;
        });

        $this->info("Synced the Admin role for {$updated} compan".($updated === 1 ? 'y' : 'ies').'.');

        return self::SUCCESS;
    }
}

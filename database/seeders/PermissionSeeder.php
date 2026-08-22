<?php

namespace Database\Seeders;

use App\Enums\Permission as PermissionEnum;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

/**
 * Ensures every permission in the App\Enums\Permission vocabulary exists as
 * a row. Permissions themselves are global (not company-scoped) - only
 * Roles, and who holds them, are scoped by company. Idempotent: safe to
 * run again after adding new cases to the enum.
 */
class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        foreach (PermissionEnum::cases() as $permission) {
            Permission::firstOrCreate([
                'name' => $permission->value,
                'guard_name' => 'web',
            ]);
        }
    }
}

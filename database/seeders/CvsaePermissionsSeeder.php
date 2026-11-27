<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class CvsaePermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $permission = Permission::findOrCreate('ResetStudentPassword', 'web');
        $exportPermission = Permission::findOrCreate('ExportCvsaeApplications', 'web');
        $superAdminRole = Role::query()->where('name', 'super_admin')->where('guard_name', 'web')->first();

        $superAdminRole?->givePermissionTo($permission);
        $superAdminRole?->givePermissionTo($exportPermission);
    }
}

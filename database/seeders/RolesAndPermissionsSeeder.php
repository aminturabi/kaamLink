<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'workers.verify',
            'occupations.manage',
            'locations.manage',
            'bookings.manage',
            'commissions.manage',
            'settlements.record',
            'complaints.manage',
            'reviews.moderate',
            'reports.view',
            'contacts.view_private',
            'staff.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $superAdmin = Role::findOrCreate('super_admin', 'web');
        $superAdmin->syncPermissions($permissions);

        $adminStaff = Role::findOrCreate('admin_staff', 'web');
        $adminStaff->syncPermissions([
            'workers.verify',
            'occupations.manage',
            'locations.manage',
            'bookings.manage',
            'settlements.record',
            'complaints.manage',
            'reviews.moderate',
            'reports.view',
        ]);

        Role::findOrCreate('customer', 'web');
        Role::findOrCreate('worker', 'web');
    }
}

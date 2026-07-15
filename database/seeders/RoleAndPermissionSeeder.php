<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\DB;
use App\Models\User;

class RoleAndPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Rename existing permissions if they exist to avoid stranding them
        $renames = [
            'view-nodes' => 'view-sensors',
            'manage-nodes' => 'manage-sensors',
            'view-devices' => 'view-parameters',
            'manage-devices' => 'manage-parameters',
        ];
        foreach($renames as $old => $new) {
            $perm = Permission::where('name', $old)->first();
            if ($perm) {
                $perm->name = $new;
                $perm->save();
            }
        }

        // 2. Cleanup deprecated permissions
        Permission::where('name', 'acknowledge-alarms')->delete();

        // 3. Create Permissions
        $permissions = [
            'view-dashboard',
            'view-areas',
            'manage-areas',
            'view-sensors',
            'manage-sensors',
            'view-parameters',
            'manage-parameters',
            'view-alarm-rules',
            'manage-alarm-rules',
            'view-alarm-logs',
            'receive-alarm-push',
            'view-logs',
            'export-logs',
            'view-trending',
            'view-connection-logs',
            'manage-users',
            'manage-roles',
            'view-mqtt-brokers',
            'manage-mqtt-brokers',
            'view activity logs',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // 3. Create Roles and assign created permissions
        $superAdmin = Role::firstOrCreate(['name' => 'Super Admin']);
        $superAdmin->syncPermissions($permissions);

        $engineer = Role::firstOrCreate(['name' => 'Engineer']);
        $engineer->syncPermissions([
            'view-dashboard',
            'view-areas',
            'manage-areas',
            'view-sensors',
            'manage-sensors',
            'view-parameters',
            'manage-parameters',
            'view-alarm-rules',
            'manage-alarm-rules',
            'view-alarm-logs',
            'receive-alarm-push',
            'view-logs',
            'export-logs',
            'view-trending',
            'view-connection-logs',
            'view-mqtt-brokers',
            'manage-mqtt-brokers',
        ]);

        $operator = Role::firstOrCreate(['name' => 'Operator']);
        $operator->syncPermissions([
            'view-dashboard',
            'view-areas',
            'view-sensors',
            'view-parameters',
            'view-alarm-rules',
            'view-alarm-logs',
            'receive-alarm-push',
            'view-logs',
            'export-logs',
            'view-trending',
            'view-mqtt-brokers',
        ]);

        $viewer = Role::firstOrCreate(['name' => 'Viewer']);
        $viewer->syncPermissions([
            'view-dashboard',
            'view-areas',
            'view-sensors',
            'view-parameters',
            'view-alarm-rules',
            'view-alarm-logs',
            'view-logs',
            'view-trending',
            'view-mqtt-brokers',
        ]);

        // 3. Migrate existing users to new roles based on 'admin' column (if it exists)
        // Since we dropped 'role' column, we might not know who is who if we already migrated.
        // But typically seeders run after migration. If 'role' is dropped, we can just assign the first user as Super Admin.
        $firstUser = User::first();
        if ($firstUser) {
            $firstUser->assignRole('Super Admin');
        }
    }
}

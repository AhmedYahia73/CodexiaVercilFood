<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Services\PermissionService;
use Illuminate\Database\Seeder;

class RoleAndPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            'Super Admin',
            'Manager',
            'Cashier',
            'Kitchen Staff',
            'Delivery Driver',
        ];

        $availablePermissions = PermissionService::getAvailablePermissions();
        $now = now();

        foreach ($roles as $roleName) {
            $role = Role::firstOrCreate(['name' => $roleName]);

            if ($roleName === 'Super Admin') {
                // Replace any legacy/incomplete permissions so Super Admin has full access to all modules.
                Permission::where('role_id', $role->id)->delete();

                $rows = [];
                foreach (array_keys($availablePermissions) as $module) {
                    $rows[] = [
                        'role_id' => $role->id,
                        'name' => $module,
                        'action' => 'all',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                Permission::insert($rows);

                continue;
            }

            foreach ($availablePermissions as $module => $actions) {
                foreach ($actions as $action) {
                    if ($action === 'all') {
                        continue;
                    }

                    Permission::firstOrCreate([
                        'role_id' => $role->id,
                        'name' => $module,
                        'action' => $action,
                    ]);
                }
            }
        }
    }
}

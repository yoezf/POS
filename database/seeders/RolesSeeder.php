<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Creates every permission in config/pos.php and the default roles. Safe to run again:
 * new permissions are added; a role that already exists keeps the ticks its owner chose.
 */
class RolesSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $all = collect(config('pos.permissions'))->flatMap(fn ($group) => array_keys($group));
        foreach ($all as $name) {
            Permission::findOrCreate($name, 'web');
        }

        foreach (config('pos.roles') as $name => $permissions) {
            $role = Role::where('name', $name)->where('guard_name', 'web')->first();
            if ($role) {
                continue;
            }
            $role = Role::create(['name' => $name, 'guard_name' => 'web']);
            $role->syncPermissions($permissions === '*' ? $all->all() : $permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}

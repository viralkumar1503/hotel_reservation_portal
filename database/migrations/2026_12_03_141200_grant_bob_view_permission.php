<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        Permission::findOrCreate('bob.view', 'web');

        $admin = Role::findOrCreate('Administrator', 'web');
        $admin->givePermissionTo('bob.view');

        $user = Role::findOrCreate('User', 'web');
        $user->givePermissionTo('bob.view');

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permission = Permission::query()
            ->where('guard_name', 'web')
            ->where('name', 'bob.view')
            ->first();

        if ($permission !== null) {
            foreach (Role::query()->where('guard_name', 'web')->get() as $role) {
                $role->revokePermissionTo($permission);
            }

            $permission->delete();
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};

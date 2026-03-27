<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $allPerms = Permission::all()->pluck('name')->toArray();

        $matrix = [
            'Администратор' => $allPerms,
            'Руководитель компании' => [
                'view_tasks', 'create_tasks', 'edit_tasks',
                'view_cycling', 'create_cycling', 'edit_cycling',
                'view_analytics', 'view_schedule',
                'manage_subdivisions',
            ],
            'Руководитель отдела' => [
                'view_tasks', 'create_tasks', 'edit_tasks',
                'view_cycling', 'create_cycling', 'edit_cycling',
                'view_analytics', 'view_schedule',
            ],
            'Сотрудник' => [
                'view_tasks', 'create_tasks',
                'view_cycling', 'create_cycling',
                'view_analytics', 'view_schedule',
            ],
        ];

        foreach ($matrix as $roleName => $perms) {
            $role = Role::where('name', $roleName)->first();
            if ($role) {
                $role->syncPermissions($perms);
            }
        }

        $superAdmin = Role::where('name', 'Super-Admin')->first();
        if ($superAdmin) {
            $superAdmin->syncPermissions(Permission::all());
        }
    }

    public function down(): void
    {
        foreach (['Администратор', 'Руководитель компании', 'Руководитель отдела', 'Сотрудник'] as $roleName) {
            $role = Role::where('name', $roleName)->first();
            $role?->syncPermissions([]);
        }
        // nothing to delete
    }
};

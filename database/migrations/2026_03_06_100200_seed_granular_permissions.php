<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;

return new class extends Migration
{
    public function up(): void
    {
        $permissions = [
            'view_tasks',
            'create_tasks',
            'edit_tasks',
            'delete_tasks',
            'view_cycling',
            'create_cycling',
            'edit_cycling',
            'delete_cycling',
            'view_analytics',
            'view_schedule',
            'manage_users',
            'manage_subdivisions',
            'manage_roles',
            'manage_notifications',
            'manage_access',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }
    }

    public function down(): void
    {
        $permissions = [
            'view_tasks', 'create_tasks', 'edit_tasks', 'delete_tasks',
            'view_cycling', 'create_cycling', 'edit_cycling', 'delete_cycling',
            'view_analytics', 'view_schedule',
            'manage_users', 'manage_subdivisions', 'manage_roles',
            'manage_notifications', 'manage_access',
        ];

        Permission::whereIn('name', $permissions)->delete();
    }
};

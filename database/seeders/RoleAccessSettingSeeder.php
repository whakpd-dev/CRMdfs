<?php

namespace Database\Seeders;

use App\Models\RoleAccessSetting;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleAccessSettingSeeder extends Seeder
{
    public function run(): void
    {
        $availableSettings = ['edit_departments', 'edit_tasks', 'complete_tasks'];
        $roles = Role::all();

        // Default values for each role
        $roleDefaults = [
            'Super-Admin' => [
                'edit_departments' => true,
                'edit_tasks' => true,
                'complete_tasks' => true,
            ],
            'Администратор' => [
                'edit_departments' => true,
                'edit_tasks' => true,
                'complete_tasks' => true,
            ],
            'Руководитель компании' => [
                'edit_departments' => false,
                'edit_tasks' => true,
                'complete_tasks' => true,
            ],
            'Руководитель отдела' => [
                'edit_departments' => false,
                'edit_tasks' => true,
                'complete_tasks' => true,
            ],
            'Сотрудник' => [
                'edit_departments' => false,
                'edit_tasks' => false,
                'complete_tasks' => true,
            ],
        ];

        foreach ($roles as $role) {
            foreach ($availableSettings as $settingName) {
                // Get default value for this role and setting, or use false as fallback
                $defaultValue = $roleDefaults[$role->name][$settingName] ?? false;
                
                RoleAccessSetting::firstOrCreate([
                    'role_id' => $role->id,
                    'setting_name' => $settingName,
                ], [
                    'value' => $defaultValue,
                ]);
            }
        }
    }
}

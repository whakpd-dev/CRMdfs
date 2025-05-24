<?php

namespace Database\Seeders;

use App\Models\NotificationType;
use App\Models\RoleNotificationSetting;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleNotificationSettingSeeder extends Seeder
{
    public function run(): void
    {
        $types = NotificationType::all();
        $roles = Role::all();

        foreach ($roles as $role) {
            foreach ($types as $type) {
                RoleNotificationSetting::firstOrCreate([
                    'role_id' => $role->id,
                    'notification_type_id' => $type->id,
                ], [
                    'enabled' => true,
                ]);
            }
        }
    }
}

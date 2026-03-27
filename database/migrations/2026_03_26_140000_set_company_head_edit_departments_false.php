<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Руководитель компании: редактирование досок задач отключено по ТЗ.
     */
    public function up(): void
    {
        $roleId = DB::table('roles')->where('name', 'Руководитель компании')->value('id');
        if ($roleId) {
            DB::table('role_access_settings')
                ->where('role_id', $roleId)
                ->where('setting_name', 'edit_departments')
                ->update(['value' => false]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $roleId = DB::table('roles')->where('name', 'Руководитель компании')->value('id');
        if ($roleId) {
            DB::table('role_access_settings')
                ->where('role_id', $roleId)
                ->where('setting_name', 'edit_departments')
                ->update(['value' => true]);
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $types = [
            ['code' => 'birthday_notification', 'name' => 'День рождения сотрудника', 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'work_anniversary', 'name' => 'Годовщина работы сотрудника', 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'holiday_notification', 'name' => 'Поздравление с праздником', 'created_at' => now(), 'updated_at' => now()],
        ];

        foreach ($types as $type) {
            DB::table('notification_types')->updateOrInsert(
                ['code' => $type['code']],
                $type
            );
        }
    }

    public function down(): void
    {
        DB::table('notification_types')->whereIn('code', [
            'birthday_notification',
            'work_anniversary',
            'holiday_notification',
        ])->delete();
    }
};

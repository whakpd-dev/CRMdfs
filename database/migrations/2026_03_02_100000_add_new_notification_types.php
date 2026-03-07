<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $types = [
            ['code' => 'task_rejected', 'name' => 'Задача отклонена', 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'task_returned_to_work', 'name' => 'Задача возвращена в работу', 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'task_deadline_today', 'name' => 'Дедлайн сегодня', 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'daily_digest', 'name' => 'Ежедневная сводка задач', 'created_at' => now(), 'updated_at' => now()],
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
            'task_rejected',
            'task_returned_to_work',
            'task_deadline_today',
            'daily_digest',
        ])->delete();
    }
};

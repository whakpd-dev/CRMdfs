<?php

namespace Database\Seeders;

use App\Models\NotificationType;
use Illuminate\Database\Seeder;

class NotificationTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['code' => 'task_created', 'name' => 'Задача создана'],
            ['code' => 'task_completed', 'name' => 'Задача выполнена'],
            ['code' => 'task_in_testing', 'name' => 'Задача отправлена на проверку'],
            ['code' => 'task_overdue', 'name' => 'Задача просрочена'],
            ['code' => 'task_reminder', 'name' => 'Напоминание до завершения'],
            ['code' => 'task_comment', 'name' => 'Комментарий к задаче'],
            ['code' => 'subtask_comment', 'name' => 'Комментарий к подзадаче'],
        ];

        foreach ($types as $type) {
            NotificationType::firstOrCreate(['code' => $type['code']], $type);
        }
    }
}

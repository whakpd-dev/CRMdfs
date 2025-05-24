<?php

namespace Database\Seeders;

use App\Models\NotificationType;
use Illuminate\Database\Seeder;

class NotificationTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['code' => 'task_created', 'name' => 'Task created'],
            ['code' => 'task_completed', 'name' => 'Task completed'],
            ['code' => 'task_overdue', 'name' => 'Task overdue'],
            ['code' => 'task_reminder', 'name' => 'Reminder before completion'],
            ['code' => 'task_comment', 'name' => 'Comment added to task'],
            ['code' => 'subtask_comment', 'name' => 'Comment added to subtask'],
        ];

        foreach ($types as $type) {
            NotificationType::firstOrCreate(['code' => $type['code']], $type);
        }
    }
}

<?php

namespace App\Console\Commands;

use App\Jobs\SendTelegramNotification;
use App\Models\Task;
use App\Services\NotificationService;
use Illuminate\Console\Command;

class SendOverdueTaskNotifications extends Command
{
    protected $signature = 'tasks:overdue';

    protected $description = 'Send notifications for overdue tasks';

    public function handle(NotificationService $service): void
    {
        $tasks = Task::where('status', '!=', 'completed')
            ->whereNotNull('completion_date')
            ->where('completion_date', '<', now())
            ->get();

        foreach ($tasks as $task) {
            $users = collect([$task->user, $task->responsible]);
            $recipients = $service->filterUsers($users, 'task_overdue');
            foreach ($recipients as $user) {
                $text = "⚠️ Задача просрочена: <b>{$task->title}</b>";
                SendTelegramNotification::dispatch($user->telegram_id, $text);
            }
        }
    }
}

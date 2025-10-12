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
            ->where('is_template', false)
            ->get();

        foreach ($tasks as $task) {
            // Use unique() to ensure the same user only appears once in the collection
            // This prevents duplicate notifications when creator and responsible are the same person
            $users = collect([$task->user, $task->responsible])->unique('id')->filter();
            $recipients = $service->filterUsers($users, 'task_overdue');

            // Build plain text similar to Telegram message (without HTML)
            $statusText = \App\Models\Task::STATUSES[$task->status] ?? $task->status;
            // $plainText  = "Просрочена задача: {$task->title}. Текущий статус: {$statusText}.";
            $text = "⚠️ Просрочена задача: <a href=\"" . route('tasks.index', ['task_id' => $task->id]) . "\"><b>{$task->title}</b></a>.\nТекущий статус: {$statusText}.";

            // Internal notification
            \inotify($recipients, 'task_overdue', [
                'task_id' => $task->id,
                'title'   => $text,
            ]);
            foreach ($recipients as $user) {
                SendTelegramNotification::dispatch($user->telegram_id, $text);
            }
        }
    }
}

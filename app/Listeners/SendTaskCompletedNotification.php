<?php

namespace App\Listeners;

use App\Events\TaskCompleted;
use App\Jobs\SendTelegramNotification;
use App\Services\NotificationService;

class SendTaskCompletedNotification
{
    public function __construct(private NotificationService $service)
    {
    }

    public function handle(TaskCompleted $event): void
    {
        $task = $event->task;
        $users = collect([$task->user]);
        $recipients = $this->service->filterUsers($users, 'task_completed');

        foreach ($recipients as $user) {
            $text = "✅ Задача завершена: <b>{$task->title}</b>";
            SendTelegramNotification::dispatch($user->telegram_id, $text);
        }
    }
}

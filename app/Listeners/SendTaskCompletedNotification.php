<?php

namespace App\Listeners;

use App\Events\TaskCompleted;
use App\Jobs\SendTelegramNotification;
use App\Services\NotificationService;

class SendTaskCompletedNotification
{
    public function __construct(private NotificationService $service) {}

    public function handle(TaskCompleted $event): void
    {
        $task = $event->task;
        $users = collect([$task->user]);
        $recipients = $this->service->filterUsers($users, 'task_completed');

        foreach ($recipients as $user) {
            $text = "✅ Выполнена задача: <a href=\"" . route('tasks.index', ['task_id' => $task->id]) . "\"><b>{$task->title}</b></a>.\nИсполнитель: {$task->executor?->name}.\nОтветственный: {$task->responsible?->name}.";
            SendTelegramNotification::dispatch($user->telegram_id, $text);
        }
    }
}

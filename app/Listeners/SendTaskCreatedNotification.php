<?php

namespace App\Listeners;

use App\Events\TaskCreated;
use App\Jobs\SendTelegramNotification;
use App\Services\NotificationService;

class SendTaskCreatedNotification
{
    public function __construct(private NotificationService $service) {}

    public function handle(TaskCreated $event): void
    {
        $task = $event->task;

        // Use unique() to ensure the same user only appears once in the collection
        // This prevents duplicate notifications when responsible and executor are the same person
        $users = collect([$task->responsible, $task->executor])->unique('id')->filter();
        $recipients = $this->service->filterUsers($users, 'task_created');

        // Internal notification
        \inotify($recipients, 'task_created', ['task_id' => $task->id, 'title' => $task->title]);

        foreach ($recipients as $user) {
            $priorityText = \App\Models\Task::PRIORITIES[$task->priority] ?? $task->priority;
            $text = "🆕 Создана новая задача: <a href=\"" . route('tasks.index', ['task_id' => $task->id]) . "\"><b>{$task->title}</b></a>.\nПриоритет: {$priorityText}.\nДедлайн: {$task->completion_date?->format('d.m H:i')}";
            SendTelegramNotification::dispatch($user->telegram_id, $text);
        }
    }
}

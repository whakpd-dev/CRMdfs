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

        // Ensure observers relationship is loaded
        $task->load(['user', 'responsible', 'responsibles', 'observers']);

        $users = collect([$task->user]);
        $users = $users->merge($task->responsibles)->merge($task->observers);

        $recipients = $this->service->filterUsers($users, 'task_completed');

        // Build plain text similar to Telegram message (without HTML)
        // $plainText = "Выполнена задача: {$task->title}. Ответственный: {$task->responsible?->name}.";
        $text = "✅ Выполнена задача: <a href=\"" . route('tasks.index', ['task_id' => $task->id, 'completed' => true]) . "\"><b>{$task->title}</b></a>.\nОтветственный: {$task->responsible?->name} {$task->responsible?->surname} {$task->responsible?->position}.";

        // Internal notification
        \inotify($recipients, 'task_completed', [
            'task_id' => $task->id,
            'title'   => $text,
        ]);

        foreach ($recipients as $user) {
            SendTelegramNotification::dispatch($user->telegram_id, $text);
        }
    }
}

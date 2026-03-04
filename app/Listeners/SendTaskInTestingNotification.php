<?php

namespace App\Listeners;

use App\Events\TaskInTesting;
use App\Jobs\SendTelegramNotification;
use App\Services\NotificationService;

class SendTaskInTestingNotification
{
    public function __construct(private NotificationService $service) {}

    public function handle(TaskInTesting $event): void
    {
        $task = $event->task;

        // Ensure observers relationship is loaded
        $task->load(['user', 'responsible', 'responsibles', 'observers']);

        $users = collect([$task->user]);
        $users = $users->merge($task->responsibles)->merge($task->observers);
        $recipients = $this->service->filterUsers($users, 'task_in_testing');

        // Build plain text similar to Telegram message (without HTML)
        // $plainText = "Задача {$task->title} отправлена на проверку";
        $text = "Задача <a href=\"" . route('tasks.index', ['task_id' => $task->id]) . "\">{$task->title}</a> отправлена на проверку";

        // Add responsible user information
        if ($task->responsible) {
            $text .= "\nОтветственный: " . $task->responsible->name . ' ' . $task->responsible->surname . ' ' . $task->responsible->position;
        }

        // Internal notification
        \inotify($recipients, 'task_in_testing', [
            'task_id' => $task->id,
            'title'   => $text,
        ]);

        foreach ($recipients as $user) {
            SendTelegramNotification::dispatch($user->telegram_id, $text);
        }
    }
}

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
        $users = collect([$task->user]);
        $recipients = $this->service->filterUsers($users, 'task_in_testing');

        // Internal notification
        \inotify($recipients, 'task_in_testing', ['task_id' => $task->id, 'title' => $task->title]);

        foreach ($recipients as $user) {
            $text = "Задача <a href=\"" . route('tasks.index', ['task_id' => $task->id]) . "\">{$task->title}</a> отправлена на проверку";
            SendTelegramNotification::dispatch($user->telegram_id, $text);
        }
    }
}

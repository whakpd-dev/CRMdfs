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

        foreach ($recipients as $user) {
            $text = "🔍 Задача отправлена на тестирование: <a href=\"" . route('tasks.index', ['task_id' => $task->id]) . "\"><b>{$task->title}</b></a>.\nОтветственный: {$task->responsible?->name}.";
            SendTelegramNotification::dispatch($user->telegram_id, $text);
        }
    }
}

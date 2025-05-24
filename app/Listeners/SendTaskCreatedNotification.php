<?php

namespace App\Listeners;

use App\Events\TaskCreated;
use App\Jobs\SendTelegramNotification;
use App\Services\NotificationService;

class SendTaskCreatedNotification
{
    public function __construct(private NotificationService $service)
    {
    }

    public function handle(TaskCreated $event): void
    {
        $task = $event->task;
        $users = collect([$task->responsible, $task->executor]);
        $recipients = $this->service->filterUsers($users, 'task_created');

        foreach ($recipients as $user) {
            $text = "🆕 Задача создана: <b>{$task->title}</b>\nПриоритет: {$task->priority}\nСрок: {$task->completion_date?->format('d.m H:i')}";
            SendTelegramNotification::dispatch($user->telegram_id, $text);
        }
    }
}

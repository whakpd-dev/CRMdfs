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

        foreach ($recipients as $user) {
            $text = "🆕 Создана новая задача <b>{$task->title}</b> + <a href=\"" . route('tasks.index') . "\">ссылка на задачу</a>.\nПриоритет: {$task->priority}.\nДедлайн: {$task->completion_date?->format('d.m H:i')}";
            SendTelegramNotification::dispatch($user->telegram_id, $text);
        }
    }
}

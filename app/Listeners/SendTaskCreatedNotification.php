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

        // Reload the task with observers relationship to ensure we have the complete data
        // This is necessary because observers are attached after the task creation event is fired
        $task->load(['responsible', 'responsibles', 'observers']);

        // Use unique() to ensure the same user only appears once in the collection
        // This prevents duplicate notifications when responsible and observers overlap
        $users = collect([$task->responsible])->merge($task->responsibles)->merge($task->observers)->unique('id')->filter();
        $recipients = $this->service->filterUsers($users, 'task_created');

        $priorityText = \App\Models\Task::PRIORITIES[$task->priority] ?? $task->priority;
        // Build plain text for internal notification (similar to Telegram but without HTML)
        $deadline = $task->completion_date?->format('d.m H:i') ?? '—';
        // $plainText = "Создана новая задача: {$task->title}. Приоритет: {$priorityText}. Дедлайн: {$deadline}";
        $text = "🆕 Создана новая задача: <a href=\"" . route('tasks.index', ['task_id' => $task->id]) . "\"><b>{$task->title}</b></a>.\nПриоритет: {$priorityText}.\nДедлайн: {$task->completion_date?->format('d.m H:i')}";

        // Internal notification
        \inotify($recipients, 'task_created', [
            'task_id' => $task->id,
            'title'   => $text,
        ]);

        foreach ($recipients as $user) {
            SendTelegramNotification::dispatch($user->telegram_id, $text);
        }
    }
}

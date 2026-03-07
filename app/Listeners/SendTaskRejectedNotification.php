<?php

namespace App\Listeners;

use App\Events\TaskRejected;
use App\Jobs\SendTelegramNotification;
use App\Services\NotificationService;

class SendTaskRejectedNotification
{
    public function __construct(private NotificationService $service) {}

    public function handle(TaskRejected $event): void
    {
        $task = $event->task;
        $task->load(['user', 'responsible', 'responsibles', 'observers']);

        $users = collect([$task->responsible])
            ->merge($task->responsibles ?? [])
            ->merge($task->observers ?? [])
            ->unique('id')
            ->filter();

        $recipients = $this->service->filterUsers($users, 'task_rejected');

        $rejectedBy = auth()->user();
        $rejectedByName = $rejectedBy ? "{$rejectedBy->name} {$rejectedBy->surname}" : 'Руководитель';

        $text = "❌ Задача отклонена: <a href=\"" . route('tasks.index', ['task_id' => $task->id]) . "\"><b>{$task->title}</b></a>.\nОтклонил: {$rejectedByName}";

        \inotify($recipients, 'task_rejected', [
            'task_id' => $task->id,
            'title' => $text,
        ]);

        foreach ($recipients as $user) {
            SendTelegramNotification::dispatch($user->telegram_id, $text);
        }
    }
}

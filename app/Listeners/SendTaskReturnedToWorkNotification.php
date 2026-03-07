<?php

namespace App\Listeners;

use App\Events\TaskReturnedToWork;
use App\Jobs\SendTelegramNotification;
use App\Models\Task;
use App\Services\NotificationService;

class SendTaskReturnedToWorkNotification
{
    public function __construct(private NotificationService $service) {}

    public function handle(TaskReturnedToWork $event): void
    {
        $task = $event->task;
        $task->load(['user', 'responsible', 'responsibles', 'observers']);

        $users = collect([$task->responsible])
            ->merge($task->responsibles ?? [])
            ->merge($task->observers ?? [])
            ->unique('id')
            ->filter();

        $recipients = $this->service->filterUsers($users, 'task_returned_to_work');

        $previousStatusText = Task::STATUSES[$event->previousStatus] ?? $event->previousStatus;
        $newStatusText = Task::STATUSES[$task->status] ?? $task->status;

        $returnedBy = auth()->user();
        $returnedByName = $returnedBy ? "{$returnedBy->name} {$returnedBy->surname}" : '';

        $text = "🔄 Задача возвращена в работу: <a href=\"" . route('tasks.index', ['task_id' => $task->id]) . "\"><b>{$task->title}</b></a>.\n{$previousStatusText} → {$newStatusText}";
        if ($returnedByName) {
            $text .= "\nВернул: {$returnedByName}";
        }

        \inotify($recipients, 'task_returned_to_work', [
            'task_id' => $task->id,
            'title' => $text,
        ]);

        foreach ($recipients as $user) {
            SendTelegramNotification::dispatch($user->telegram_id, $text);
        }
    }
}

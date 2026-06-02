<?php

namespace App\Listeners;

use App\Events\TaskReturnedToWork;
use App\Jobs\SendTelegramNotification;
use App\Services\NotificationService;
use App\Services\TaskNotificationTextService;

class SendTaskReturnedToWorkNotification
{
    public function __construct(private NotificationService $service, private TaskNotificationTextService $textService) {}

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

        $text = $this->textService->returned($task, $event->previousStatus, auth()->user());

        \inotify($recipients, 'task_returned_to_work', [
            'task_id' => $task->id,
            'title' => $text,
        ]);

        foreach ($recipients as $user) {
            SendTelegramNotification::dispatch($user->telegram_id, $text);
        }
    }
}

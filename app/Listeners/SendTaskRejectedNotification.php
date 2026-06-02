<?php

namespace App\Listeners;

use App\Events\TaskRejected;
use App\Jobs\SendTelegramNotification;
use App\Services\NotificationService;
use App\Services\TaskNotificationTextService;

class SendTaskRejectedNotification
{
    public function __construct(private NotificationService $service, private TaskNotificationTextService $textService) {}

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

        $text = $this->textService->rejected($task, auth()->user());

        \inotify($recipients, 'task_rejected', [
            'task_id' => $task->id,
            'title' => $text,
        ]);

        foreach ($recipients as $user) {
            SendTelegramNotification::dispatch($user->telegram_id, $text);
        }
    }
}

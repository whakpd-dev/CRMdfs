<?php

namespace App\Listeners;

use App\Events\TaskInTesting;
use App\Jobs\SendTelegramNotification;
use App\Services\NotificationService;
use App\Services\TaskNotificationTextService;

class SendTaskInTestingNotification
{
    public function __construct(private NotificationService $service, private TaskNotificationTextService $textService) {}

    public function handle(TaskInTesting $event): void
    {
        $task = $event->task;

        // Ensure observers relationship is loaded
        $task->load(['user', 'responsible', 'responsibles', 'observers']);

        $users = collect([$task->user]);
        $users = $users->merge($task->responsibles)->merge($task->observers);
        $recipients = $this->service->filterUsers($users, 'task_in_testing');

        $text = $this->textService->inTesting($task);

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

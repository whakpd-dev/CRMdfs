<?php
namespace App\Listeners;
use App\Events\TaskDelegated;
use App\Jobs\SendTelegramNotification;
use App\Services\NotificationService;
use App\Services\TaskNotificationTextService;

class SendTaskDelegatedNotification
{
    public function __construct(private NotificationService $service, private TaskNotificationTextService $textService) {}

    public function handle(TaskDelegated $event): void
    {
        $task = $event->task;
        $newResponsible = $event->newResponsible;
        
        $recipients = $this->service->filterUsers([$newResponsible], 'task_delegated');
        
        $task->loadMissing(['user', 'responsible', 'responsibles']);
        $text = $this->textService->delegated($task);
        
        \inotify($recipients, 'task_delegated', [
            'task_id' => $task->id,
            'title' => $text,
        ]);
        
        foreach ($recipients as $user) {
            SendTelegramNotification::dispatch($user->telegram_id, $text);
        }
    }
}

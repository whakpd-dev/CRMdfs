<?php
namespace App\Listeners;
use App\Events\TaskDelegated;
use App\Jobs\SendTelegramNotification;
use App\Services\NotificationService;

class SendTaskDelegatedNotification
{
    public function __construct(private NotificationService $service) {}

    public function handle(TaskDelegated $event): void
    {
        $task = $event->task;
        $newResponsible = $event->newResponsible;
        
        $recipients = $this->service->filterUsers([$newResponsible], 'task_delegated');
        
        $deadline = $task->completion_date?->format('d.m H:i') ?? '—';
        $text = "📋 Вам назначена задача: <a href=\"" . route('tasks.index', ['task_id' => $task->id]) . "\"><b>{$task->title}</b></a>.\nДедлайн: {$deadline}";
        
        \inotify($recipients, 'task_delegated', [
            'task_id' => $task->id,
            'title' => $text,
        ]);
        
        foreach ($recipients as $user) {
            SendTelegramNotification::dispatch($user->telegram_id, $text);
        }
    }
}

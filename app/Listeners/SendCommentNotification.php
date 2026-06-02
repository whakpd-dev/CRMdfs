<?php

namespace App\Listeners;

use App\Events\CommentAdded;
use App\Jobs\SendTelegramNotification;
use App\Services\NotificationService;
use App\Services\TaskNotificationTextService;

class SendCommentNotification
{
    public function __construct(private NotificationService $service, private TaskNotificationTextService $textService) {}

    public function handle(CommentAdded $event): void
    {
        $comment = $event->comment;
        $commentable = $comment->commentable;

        $users = collect();
        $isTask = $commentable instanceof \App\Models\Task;

        if ($isTask) {
            $typeCode = 'task_comment';
            $task = $commentable;
            // Ensure observers relationship is loaded
            $task->load(['user', 'responsible', 'responsibles', 'observers']);
            $users->push($task->user, $task->responsible);
            $users = $users->merge($task->responsibles)->merge($task->observers);
        } else {
            // Subtask comment
            $typeCode = 'subtask_comment';
            $task = $commentable->task ?? null;
            if ($task) {
                $task->load(['user', 'responsible', 'responsibles', 'observers']);
                $users->push($task->user, $task->responsible);
                $users = $users->merge($task->responsibles)->merge($task->observers);
            }
        }

        // Exclude the author and then ensure uniqueness / remove nulls
        $users = $users
            ->reject(fn ($u) => $u && $u->id === $comment->user_id)
            ->unique('id')
            ->filter();
        $recipients = $this->service->filterUsers($users, $typeCode);

        // Build plain text similar to Telegram message (without HTML)
        // if ($isTask) {
        //     $plainText = "Добавлен комментарий к задаче {$task?->title}.";
        // } else {
        //     $plainText = "Добавлен комментарий к подзадаче {$task?->title}.";
        // }

        $text = $task ? $this->textService->comment($task, ! $isTask) : '💬 Добавлен комментарий';

        // Internal notification
        \inotify($recipients, $typeCode, [
            'task_id' => $task?->id,
            'title'   => $text,
        ]);

        foreach ($recipients as $user) {

            SendTelegramNotification::dispatch($user->telegram_id, $text);
        }
    }
}

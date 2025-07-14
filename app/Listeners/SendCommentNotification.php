<?php

namespace App\Listeners;

use App\Events\CommentAdded;
use App\Jobs\SendTelegramNotification;
use App\Services\NotificationService;

class SendCommentNotification
{
    public function __construct(private NotificationService $service) {}

    public function handle(CommentAdded $event): void
    {
        $comment = $event->comment;
        $commentable = $comment->commentable;

        $users = collect();
        $isTask = $commentable instanceof \App\Models\Task;

        if ($isTask) {
            $typeCode = 'task_comment';
            $task = $commentable;
            $users->push($task->user, $task->responsible, $task->executor);
        } else {
            // Subtask comment
            $typeCode = 'subtask_comment';
            $task = $commentable->task ?? null;
            if ($task) {
                $users->push($task->user, $task->responsible, $task->executor);
            }
        }

        // Use unique('id') to ensure the same user only appears once and filter out nulls
        $users = $users->unique('id')->filter();
        $recipients = $this->service->filterUsers($users, $typeCode);

        // Build plain text similar to Telegram message (without HTML)
        if ($isTask) {
            $plainText = "Добавлен комментарий к задаче {$task?->title}.";
        } else {
            $plainText = "Добавлен комментарий к подзадаче {$task?->title}.";
        }

        // Internal notification
        \inotify($recipients, $typeCode, [
            'task_id' => $task?->id,
            'title'   => $plainText,
        ]);

        foreach ($recipients as $user) {
            if ($isTask) {
                $text = "💬 Добавлен комментарий к задаче <a href=\"" . route('tasks.index', ['task_id' => $task->id]) . "\"><b>" . ($commentable->title ?? '') . "</b></a>.";
            } else {
                $text = "💬 Добавлен комментарий к подзадаче <a href=\"" . route('tasks.index', ['task_id' => $task->id]) . "\"><b>" . ($task->title ?? '') . "</b></a>.";
            }
            SendTelegramNotification::dispatch($user->telegram_id, $text);
        }
    }
}

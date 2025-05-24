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
        if ($commentable instanceof \App\Models\Task) {
            $typeCode = 'task_comment';
            $users->push($commentable->user, $commentable->responsible, $commentable->executor);
        } else {
            // Subtask comment
            $typeCode = 'subtask_comment';
            $task = $commentable->task ?? null;
            if ($task) {
                $users->push($task->user, $task->responsible, $task->executor);
            }
        }
        $recipients = $this->service->filterUsers($users->unique(), $typeCode);
        foreach ($recipients as $user) {
            $text = "💬 Новый комментарий к задаче: <b>" . ($commentable->title ?? '') . "</b>";
            SendTelegramNotification::dispatch($user->telegram_id, $text);
        }
    }
}

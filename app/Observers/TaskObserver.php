<?php

namespace App\Observers;

use App\Models\Task;
use App\Events\TaskCreated;
use App\Events\TaskCompleted;
use App\Events\TaskInTesting;
use App\Events\TaskRejected;
use App\Events\TaskReturnedToWork;

class TaskObserver
{
    public function created(Task $task): void
    {
        if ($task->is_template) {
            return;
        }

        event(new TaskCreated($task));
    }

    public function updated(Task $task): void
    {
        if (!$task->isDirty('status')) {
            return;
        }

        $previousStatus = $task->getOriginal('status');
        $newStatus = $task->status;

        if ($newStatus === 'completed') {
            event(new TaskCompleted($task));
        }

        if ($newStatus === 'testing') {
            event(new TaskInTesting($task));
        }

        if ($newStatus === 'rejected') {
            event(new TaskRejected($task));
        }

        $returnStatuses = ['created', 'in_progress'];
        $fromStatuses = ['testing', 'rejected', 'waiting_after_resolution', 'completed'];
        if (in_array($newStatus, $returnStatuses) && in_array($previousStatus, $fromStatuses)) {
            event(new TaskReturnedToWork($task, $previousStatus));
        }
    }
}

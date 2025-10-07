<?php

namespace App\Observers;

use App\Models\Task;
use App\Events\TaskCreated;
use App\Events\TaskCompleted;
use App\Events\TaskInTesting;

class TaskObserver
{
    public function created(Task $task): void
    {
        // Skip notifications for template tasks (is_template = true)
        // Generated tasks (with schedule_id but is_template = false) should send notifications
        if ($task->is_template) {
            return;
        }

        event(new TaskCreated($task));
    }

    public function updated(Task $task): void
    {
        if ($task->isDirty('status') && $task->status === 'completed') {
            event(new TaskCompleted($task));
        }

        if ($task->isDirty('status') && $task->status === 'testing') {
            event(new TaskInTesting($task));
        }
    }

}

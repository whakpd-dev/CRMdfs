<?php

namespace App\Observers;

use App\Models\Task;
use App\Events\TaskCreated;
use App\Events\TaskCompleted;

class TaskObserver
{
    public function created(Task $task): void
    {
        event(new TaskCreated($task));
    }

    public function updated(Task $task): void
    {
        if ($task->isDirty('status') && $task->status === 'completed') {
            event(new TaskCompleted($task));
        }
    }
}

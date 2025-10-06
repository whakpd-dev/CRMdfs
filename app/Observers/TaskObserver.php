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
        // Skip notifications for template tasks (tasks that have a Schedule relationship)
        // Generated tasks (with schedule_id) should still send notifications
        if ($this->isTemplateTask($task)) {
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

    /**
     * Check if a task is a template task (has a Schedule relationship).
     * Template tasks should not send notifications when created.
     * 
     * @param Task $task
     * @return bool
     */
    private function isTemplateTask(Task $task): bool
    {
        // A task is a template if it has a Schedule relationship (not schedule_id)
        // This means it's the original task that defines the recurring schedule
        return $task->schedule()->exists();
    }
}

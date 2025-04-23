<?php

namespace App\Console\Commands;

use App\Models\Schedule;
use Illuminate\Console\Command;

class ManageScheduledTasks extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'manage:scheduled-tasks {--force}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $schedules = Schedule::all();
        foreach ($schedules as $schedule) {
            $schedulingTask = $schedule->task;
            $latestScheduledTask = $schedule->scheduledTasks()->latest()->first();

            echo $schedulingTask->created_at->diffInDays(now()->addDay()) . PHP_EOL;

            if ($latestScheduledTask && $latestScheduledTask?->created_at?->isToday() && !$this->option('force')) {
                continue;
            }

            if ($schedulingTask?->created_at?->isToday() && !$this->option('force')) {
                continue;
            }

            if ($latestScheduledTask && $latestScheduledTask?->created_at?->diffInDays(now()) > $schedule->cycle && !$this->option('force')) {
                continue;
            }

            $newTask = $schedulingTask->replicate();
            $newTask->status = 'created';
            $newTask->schedule_id = $schedule->id;
            $newTask->is_reviewed = false;
            $newTask->reviewer_id = null;
            $newTask->save();
            $newTask->departments()->sync($schedulingTask->departments()->get());
            $tasks = $schedulingTask->subtasks()->get();
            foreach ($tasks as $task) {
                $newTask->subtasks()->create([
                    'title' => $task->title
                ]);
            }
        }
    }
}

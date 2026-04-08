<?php

namespace App\Console\Commands;

use App\Models\Schedule;
use App\Services\RecurrenceService;
use Illuminate\Console\Command;

class ManageScheduledTasks extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'manage:scheduled-tasks {--force} {--latest-only}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate scheduled task occurrences according to recurrence modes';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $service = app(RecurrenceService::class);
        $schedules = Schedule::with(['task.observers', 'task.responsibles', 'task.subtasks', 'task.departments'])->get();

        $cap = config('scheduling.max_catchup_per_schedule', 100) ?? 100;
        $latestOnly = (bool) $this->option('latest-only');

        foreach ($schedules as $schedule) {
            try {
                $occurrences = $service->computeDueOccurrences($schedule, $latestOnly, $cap);
                if (empty($occurrences)) {
                    $this->info("Schedule #{$schedule->id}: no due occurrences");

                    continue;
                }

                $created = $service->generateTasksFor($schedule, $occurrences);
                $count = count($occurrences);
                $this->info("Schedule #{$schedule->id}: due={$count}, created={$created}");

                if ($count >= $cap && ! $latestOnly) {
                    $this->warn("Schedule #{$schedule->id}: safety cap ({$cap}) reached; additional occurrences were not generated this run");
                }
            } catch (\Throwable $e) {
                $this->error("Schedule #{$schedule->id}: error - ".$e->getMessage());
            }
        }
    }
}

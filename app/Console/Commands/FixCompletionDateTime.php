<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Task;
use Carbon\Carbon;

class FixCompletionDateTime extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tasks:fix-completion-time {--dry-run : Show how many tasks would be affected without updating}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fix completion_date and finished_at timestamps: set time to 18:00 where 00:00, and populate missing finished_at from completed_at';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        // Query 1: Tasks with completion_date having 00:00:00 time
        $completionDateQuery = Task::whereNotNull('completion_date')
            ->whereTime('completion_date', '00:00:00');

        // Query 2: Tasks with finished_at having 00:00:00 time
        $finishedAtTimeQuery = Task::whereNotNull('finished_at')
            ->whereTime('finished_at', '00:00:00');

        // Query 3: Tasks with completed_at but missing finished_at
        $missingFinishedAtQuery = Task::whereNotNull('completed_at')
            ->whereNull('finished_at');

        // Query 4: Tasks with completion_date but both completed_at and finished_at are null
        $missingBothQuery = Task::whereNotNull('completion_date')
            ->where('status', 'completed')
            ->whereNull('completed_at')
            ->whereNull('finished_at');

        $completionDateCount = $completionDateQuery->count();
        $finishedAtTimeCount = $finishedAtTimeQuery->count();
        $missingFinishedAtCount = $missingFinishedAtQuery->count();
        $missingBothCount = $missingBothQuery->count();

        $totalUpdates = $completionDateCount + $finishedAtTimeCount + $missingFinishedAtCount + $missingBothCount;

        if ($totalUpdates === 0) {
            $this->info('No tasks need to be updated.');
            return Command::SUCCESS;
        }

        if ($this->option('dry-run')) {
            $this->info("Tasks that would be updated (dry-run):");
            $this->info("- {$completionDateCount} task(s) with completion_date time 00:00 → 18:00");
            $this->info("- {$finishedAtTimeCount} task(s) with finished_at time 00:00 → 18:00");
            $this->info("- {$missingFinishedAtCount} task(s) missing finished_at (will be set from completed_at)");
            $this->info("- {$missingBothCount} task(s) missing both completed_at and finished_at (will be set randomly around completion_date)");
            $this->info("Total: {$totalUpdates} task(s) would be updated. Use without --dry-run to apply changes.");
            return Command::SUCCESS;
        }

        $bar = $this->output->createProgressBar($totalUpdates);
        $bar->start();

        // Fix completion_date times
        $completionDateQuery->chunkById(500, function ($tasks) use ($bar) {
            foreach ($tasks as $task) {
                $task->completion_date = Carbon::parse($task->completion_date)->setTime(18, 0, 0);
                $task->save();
                $bar->advance();
            }
        });

        // Fix finished_at times
        $finishedAtTimeQuery->chunkById(500, function ($tasks) use ($bar) {
            foreach ($tasks as $task) {
                $task->finished_at = Carbon::parse($task->finished_at)->setTime(18, 0, 0);
                $task->save();
                $bar->advance();
            }
        });

        // Set missing finished_at from completed_at (5 minutes earlier)
        $missingFinishedAtQuery->chunkById(500, function ($tasks) use ($bar) {
            foreach ($tasks as $task) {
                $task->finished_at = Carbon::parse($task->completed_at)->subMinutes(5);
                $task->save();
                $bar->advance();
            }
        });

        // Set both completed_at and finished_at randomly around completion_date
        $missingBothQuery->chunkById(500, function ($tasks) use ($bar) {
            foreach ($tasks as $task) {
                $completionDate = Carbon::parse($task->completion_date);

                // Random time within ±2 hours of completion_date
                $randomMinutes = rand(-120, 120);
                $completedAt = $completionDate->copy()->addMinutes($randomMinutes);

                // finished_at should be 5-15 minutes before completed_at
                $finishedAtOffset = rand(5, 15);
                $finishedAt = $completedAt->copy()->subMinutes($finishedAtOffset);

                $task->completed_at = $completedAt;
                $task->finished_at = $finishedAt;
                $task->save();
                $bar->advance();
            }
        });

        $bar->finish();
        $this->newLine();
        $this->info("\nUpdated tasks:");
        $this->info("- {$completionDateCount} completion_date times set to 18:00");
        $this->info("- {$finishedAtTimeCount} finished_at times set to 18:00");
        $this->info("- {$missingFinishedAtCount} missing finished_at populated from completed_at");
        $this->info("- {$missingBothCount} missing completed_at and finished_at set randomly around completion_date");

        return Command::SUCCESS;
    }
}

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
    protected $description = 'Set time part of completion_date to 18:00 for tasks where it is currently 00:00';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $query = Task::whereNotNull('completion_date')
            ->whereTime('completion_date', '00:00:00');

        $total = $query->count();

        if ($total === 0) {
            $this->info('No tasks need to be updated.');
            return Command::SUCCESS;
        }

        if ($this->option('dry-run')) {
            $this->info("{$total} task(s) would be updated (dry-run). Use without --dry-run to apply changes.");
            return Command::SUCCESS;
        }

        $bar = $this->output->createProgressBar($total);
        $bar->start();

        $query->chunkById(500, function ($tasks) use ($bar) {
            foreach ($tasks as $task) {
                $task->completion_date = Carbon::parse($task->completion_date)->setTime(18, 0, 0);
                $task->save();
                $bar->advance();
            }
        });

        $bar->finish();
        $this->newLine();
        $this->info("\nUpdated {$total} task(s) to 18:00.");

        return Command::SUCCESS;
    }
}

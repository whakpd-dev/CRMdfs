<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Task;
use App\Services\HtmlStorageUrlNormalizer;

class NormalizeStorageUrls extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tasks:normalize-storage-urls {--dry-run : Only show what would change without saving}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Normalize relative storage URLs to absolute in Task.description and Subtask.title';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        /** @var HtmlStorageUrlNormalizer $normalizer */
        $normalizer = app(HtmlStorageUrlNormalizer::class);

        $taskScanned = 0;
        $taskUpdated = 0;
        $subScanned = 0;
        $subUpdated = 0;

        $this->info('Starting normalization (chunk size: 100)' . ($dryRun ? ' [DRY-RUN]' : ''));

        Task::query()
            ->with('subtasks')
            ->orderBy('id')
            ->chunkById(100, function ($tasks) use (&$taskScanned, &$taskUpdated, &$subScanned, &$subUpdated, $normalizer, $dryRun) {
                foreach ($tasks as $task) {
                    $taskScanned++;

                    $originalDesc = $task->description;
                    $normalizedDesc = is_string($originalDesc) ? $normalizer->normalize($originalDesc) : $originalDesc;
                    $taskChanged = is_string($originalDesc) && $normalizedDesc !== $originalDesc;

                    if ($taskChanged) {
                        $taskUpdated++;
                        if (!$dryRun) {
                            $task->description = $normalizedDesc;
                            $task->save();
                        }
                    }

                    if ($task->relationLoaded('subtasks')) {
                        foreach ($task->subtasks as $subtask) {
                            $subScanned++;
                            $origTitle = $subtask->title;
                            $normTitle = is_string($origTitle) ? $normalizer->normalize($origTitle) : $origTitle;
                            if (is_string($origTitle) && $normTitle !== $origTitle) {
                                $subUpdated++;
                                if (!$dryRun) {
                                    $subtask->title = $normTitle;
                                    $subtask->save();
                                }
                            }
                        }
                    }
                }
            });

        $this->info('--- Summary ---');
        $this->info('Tasks scanned:   ' . $taskScanned);
        $this->info('Tasks updated:   ' . $taskUpdated);
        $this->info('Subtasks scanned:' . $subScanned);
        $this->info('Subtasks updated:' . $subUpdated);
        if ($dryRun) {
            $this->info('Dry-run: no changes were written.');
        }

        return self::SUCCESS;
    }
}

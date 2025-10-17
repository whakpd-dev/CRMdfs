<?php

namespace App\Console\Commands;

use App\Services\FileUploadService;
use Illuminate\Console\Command;

class CleanupPendingFiles extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'files:cleanup-pending {--hours=24 : Delete files older than this many hours}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Cleanup abandoned pending file uploads older than 24 hours or marked for deletion';

    protected FileUploadService $fileUploadService;

    public function __construct(FileUploadService $fileUploadService)
    {
        parent::__construct();
        $this->fileUploadService = $fileUploadService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $hours = (int) $this->option('hours');
        
        $this->info("Cleaning up pending files older than {$hours} hours or marked for deletion...");
        
        $deletedCount = $this->fileUploadService->cleanupAbandonedFiles($hours);
        
        $this->info("Cleanup complete. Deleted {$deletedCount} file(s).");
        
        return 0;
    }
}

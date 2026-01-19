<?php

namespace App\Console\Commands;

use App\Services\FileUploadService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class CleanupPendingFiles extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'files:cleanup-pending 
                            {--hours=24 : Delete files older than this many hours}
                            {--orphans : Also cleanup orphaned disk files without DB records}
                            {--dry-run : Show what would be deleted without actually deleting}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Cleanup abandoned pending file uploads older than 24 hours, marked for deletion, or orphaned on disk';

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
        $cleanOrphans = $this->option('orphans');
        $dryRun = $this->option('dry-run');

        $this->info("=== Pending Files Cleanup ===");
        $this->info("Hours threshold: {$hours}");
        $this->info("Dry run: " . ($dryRun ? 'Yes' : 'No'));
        $this->info("Clean orphans: " . ($cleanOrphans ? 'Yes' : 'No'));
        $this->newLine();

        // Step 1: Cleanup DB-tracked pending files
        $this->info("[Step 1] Cleaning up DB-tracked pending files...");
        $deletedCount = $this->fileUploadService->cleanupAbandonedFiles($hours, $dryRun);
        $this->info("  -> Deleted {$deletedCount} pending file record(s).");

        Log::info('Pending files cleanup completed', [
            'deleted_count' => $deletedCount,
            'hours_threshold' => $hours,
            'dry_run' => $dryRun,
        ]);

        // Step 2: Cleanup orphaned disk files (optional)
        if ($cleanOrphans) {
            $this->newLine();
            $this->info("[Step 2] Cleaning up orphaned disk files...");
            $orphanedCount = $this->cleanupOrphanedDiskFiles($dryRun);
            $this->info("  -> Deleted {$orphanedCount} orphaned folder(s).");

            Log::info('Orphaned disk files cleanup completed', [
                'deleted_count' => $orphanedCount,
                'dry_run' => $dryRun,
            ]);
        }

        $this->newLine();
        $this->info("=== Cleanup Complete ===");

        return 0;
    }

    /**
     * Cleanup orphaned disk files that don't have corresponding media records
     */
    protected function cleanupOrphanedDiskFiles(bool $dryRun = false): int
    {
        $disk = Storage::disk('pending_files');
        $deletedCount = 0;

        // Get all directories in pending_files disk
        $directories = $disk->directories();

        if (empty($directories)) {
            $this->info("  No directories found in pending_files disk.");
            return 0;
        }

        $this->info("  Found " . count($directories) . " directories on disk.");

        // Get all media IDs that use the pending_files disk
        $validMediaIds = Media::where('disk', 'pending_files')
            ->pluck('id')
            ->map(fn($id) => (string) $id)
            ->toArray();

        $this->info("  Found " . count($validMediaIds) . " valid media records.");

        foreach ($directories as $directory) {
            // Directory names are typically media IDs (e.g., "1", "2", "123")
            $dirName = basename($directory);

            if (!in_array($dirName, $validMediaIds)) {
                // This is an orphaned directory
                $dirSize = $this->getDirectorySize($disk, $directory);
                $this->warn("  Orphaned: {$directory} (" . $this->formatBytes($dirSize) . ")");

                if (!$dryRun) {
                    try {
                        $disk->deleteDirectory($directory);
                        $deletedCount++;
                    } catch (\Exception $e) {
                        $this->error("  Failed to delete {$directory}: " . $e->getMessage());
                        Log::error('Failed to delete orphaned directory', [
                            'directory' => $directory,
                            'error' => $e->getMessage(),
                        ]);
                    }
                } else {
                    $deletedCount++;
                }
            }
        }

        return $deletedCount;
    }

    /**
     * Get total size of a directory
     */
    protected function getDirectorySize($disk, string $directory): int
    {
        $size = 0;
        $files = $disk->allFiles($directory);

        foreach ($files as $file) {
            $size += $disk->size($file);
        }

        return $size;
    }

    /**
     * Format bytes to human readable format
     */
    protected function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;

        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }

        return round($bytes, 2) . ' ' . $units[$i];
    }
}

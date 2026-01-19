<?php

namespace App\Console\Commands;

use App\Services\FileUploadService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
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
     * Cleanup orphaned media records and their disk files
     * Orphaned = media record exists but parent PendingFileUpload model was deleted
     */
    protected function cleanupOrphanedDiskFiles(bool $dryRun = false): int
    {
        $deletedCount = 0;
        $totalSize = 0;

        // Get all media records that belong to PendingFileUpload model on pending_files disk
        $pendingMedia = Media::where('disk', 'pending_files')
            ->where('model_type', 'App\\Models\\PendingFileUpload')
            ->get();

        $this->info("  Found " . $pendingMedia->count() . " media records for PendingFileUpload.");

        // Get all existing PendingFileUpload IDs
        $existingPendingIds = \App\Models\PendingFileUpload::pluck('id')->toArray();
        $this->info("  Found " . count($existingPendingIds) . " existing PendingFileUpload records.");

        // Find orphaned media (parent model deleted)
        $orphanedMedia = $pendingMedia->filter(function ($media) use ($existingPendingIds) {
            return !in_array($media->model_id, $existingPendingIds);
        });

        $this->info("  Found " . $orphanedMedia->count() . " orphaned media records.");

        if ($orphanedMedia->isEmpty()) {
            return 0;
        }

        foreach ($orphanedMedia as $media) {
            $size = $media->size ?? 0;
            $totalSize += $size;

            $this->warn("  Orphaned media #{$media->id}: {$media->file_name} (" . $this->formatBytes($size) . ")");

            if (!$dryRun) {
                try {
                    // Delete the media record and its files
                    $media->delete();
                    $deletedCount++;

                    Log::info('Deleted orphaned media', [
                        'media_id' => $media->id,
                        'file_name' => $media->file_name,
                        'size' => $size,
                        'model_id' => $media->model_id,
                    ]);
                } catch (\Exception $e) {
                    $this->error("  Failed to delete media #{$media->id}: " . $e->getMessage());
                    Log::error('Failed to delete orphaned media', [
                        'media_id' => $media->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            } else {
                $deletedCount++;
            }
        }

        $this->info("  Total size to free: " . $this->formatBytes($totalSize));

        return $deletedCount;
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

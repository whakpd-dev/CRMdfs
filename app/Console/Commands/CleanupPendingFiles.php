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
                            {--migrate : Migrate Comment media from pending_files to comment_attachments disk}
                            {--dry-run : Show what would be done without actually doing it}';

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
        $migrateComments = $this->option('migrate');
        $dryRun = $this->option('dry-run');

        $this->info("=== Pending Files Cleanup ===");
        $this->info("Hours threshold: {$hours}");
        $this->info("Dry run: " . ($dryRun ? 'Yes' : 'No'));
        $this->info("Clean orphans: " . ($cleanOrphans ? 'Yes' : 'No'));
        $this->info("Migrate comments: " . ($migrateComments ? 'Yes' : 'No'));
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
            $this->info("  -> Deleted {$orphanedCount} orphaned item(s).");

            Log::info('Orphaned disk files cleanup completed', [
                'deleted_count' => $orphanedCount,
                'dry_run' => $dryRun,
            ]);
        }

        // Step 3: Migrate Comment media from pending_files to comment_attachments disk (optional)
        if ($migrateComments) {
            $this->newLine();
            $this->info("[Step 3] Migrating Comment media to correct disk...");
            $migratedCount = $this->migrateCommentMedia($dryRun);
            $this->info("  -> Migrated {$migratedCount} file(s).");

            Log::info('Comment media migration completed', [
                'migrated_count' => $migratedCount,
                'dry_run' => $dryRun,
            ]);
        }

        $this->newLine();
        $this->info("=== Cleanup Complete ===");

        return 0;
    }

    /**
     * Cleanup orphaned files in pending_files disk
     * Two types of orphans:
     * 1. Media records whose parent PendingFileUpload model was deleted
     * 2. Directories on disk that have no media record at all
     */
    protected function cleanupOrphanedDiskFiles(bool $dryRun = false): int
    {
        $deletedCount = 0;
        $totalSize = 0;

        // === Part 1: Cleanup orphaned media records (parent model deleted) ===
        $this->info("  [Part 1] Checking for orphaned media records...");

        $pendingMedia = Media::where('disk', 'pending_files')
            ->where('model_type', 'App\\Models\\PendingFileUpload')
            ->get();

        $this->info("    Found " . $pendingMedia->count() . " media records for PendingFileUpload.");

        $existingPendingIds = \App\Models\PendingFileUpload::pluck('id')->toArray();
        $this->info("    Found " . count($existingPendingIds) . " existing PendingFileUpload records.");

        $orphanedMedia = $pendingMedia->filter(function ($media) use ($existingPendingIds) {
            return !in_array($media->model_id, $existingPendingIds);
        });

        $this->info("    Found " . $orphanedMedia->count() . " orphaned media records.");

        foreach ($orphanedMedia as $media) {
            $size = $media->size ?? 0;
            $totalSize += $size;

            $this->warn("    Orphaned media #{$media->id}: {$media->file_name} (" . $this->formatBytes($size) . ")");

            if (!$dryRun) {
                try {
                    $media->delete();
                    $deletedCount++;
                    Log::info('Deleted orphaned media', [
                        'media_id' => $media->id,
                        'file_name' => $media->file_name,
                        'size' => $size,
                    ]);
                } catch (\Exception $e) {
                    $this->error("    Failed to delete media #{$media->id}: " . $e->getMessage());
                }
            } else {
                $deletedCount++;
            }
        }

        // === Part 2: Cleanup orphaned directories (no media record at all) ===
        $this->newLine();
        $this->info("  [Part 2] Checking for orphaned directories on disk...");

        $disk = Storage::disk('pending_files');
        $directories = $disk->directories();

        $this->info("    Found " . count($directories) . " directories on disk.");

        // Get ALL media IDs that use pending_files disk (any model type)
        $allMediaIds = Media::where('disk', 'pending_files')
            ->pluck('id')
            ->map(fn($id) => (string) $id)
            ->toArray();

        $this->info("    Found " . count($allMediaIds) . " total media records on pending_files disk.");

        $orphanedDirCount = 0;
        foreach ($directories as $directory) {
            $dirName = basename($directory);

            // Check if this directory ID exists in media table
            if (!in_array($dirName, $allMediaIds)) {
                $dirSize = $this->getDirectorySize($disk, $directory);
                $totalSize += $dirSize;
                $orphanedDirCount++;

                $this->warn("    Orphaned dir: {$dirName}/ (" . $this->formatBytes($dirSize) . ")");

                if (!$dryRun) {
                    try {
                        $disk->deleteDirectory($directory);
                        $deletedCount++;
                        Log::info('Deleted orphaned directory', [
                            'directory' => $directory,
                            'size' => $dirSize,
                        ]);
                    } catch (\Exception $e) {
                        $this->error("    Failed to delete dir {$directory}: " . $e->getMessage());
                    }
                } else {
                    $deletedCount++;
                }
            }
        }

        $this->info("    Found " . $orphanedDirCount . " orphaned directories.");
        $this->newLine();
        $this->info("  Total size to free: " . $this->formatBytes($totalSize));

        return $deletedCount;
    }

    /**
     * Get total size of a directory
     */
    protected function getDirectorySize($disk, string $directory): int
    {
        $size = 0;
        try {
            $files = $disk->allFiles($directory);
            foreach ($files as $file) {
                $size += $disk->size($file);
            }
        } catch (\Exception $e) {
            // Ignore errors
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

    /**
     * Migrate Comment media from pending_files disk to comment_attachments disk
     */
    protected function migrateCommentMedia(bool $dryRun = false): int
    {
        $migratedCount = 0;
        $totalSize = 0;

        // Find all Comment media on wrong disk
        $commentMedia = Media::where('disk', 'pending_files')
            ->where('model_type', 'App\\Models\\Comment')
            ->get();

        $this->info("  Found " . $commentMedia->count() . " Comment media on pending_files disk.");

        if ($commentMedia->isEmpty()) {
            return 0;
        }

        $fromDisk = Storage::disk('pending_files');
        $toDisk = Storage::disk('comment_attachments');

        foreach ($commentMedia as $media) {
            $size = $media->size ?? 0;
            $totalSize += $size;

            $oldPath = $media->id . '/' . $media->file_name;

            $this->warn("  Migrating media #{$media->id}: {$media->file_name} (" . $this->formatBytes($size) . ")");

            if (!$dryRun) {
                try {
                    // Check if source file exists
                    if (!$fromDisk->exists($oldPath)) {
                        $this->error("    Source file not found: {$oldPath}");
                        continue;
                    }

                    // Copy to new disk
                    $newPath = $media->id . '/' . $media->file_name;
                    $fileContent = $fromDisk->get($oldPath);
                    $toDisk->put($newPath, $fileContent);

                    // Update media record
                    $media->disk = 'comment_attachments';
                    $media->save();

                    // Delete from old disk
                    $fromDisk->delete($oldPath);
                    $fromDisk->deleteDirectory((string) $media->id);

                    $migratedCount++;

                    Log::info('Migrated comment media', [
                        'media_id' => $media->id,
                        'file_name' => $media->file_name,
                        'size' => $size,
                    ]);
                } catch (\Exception $e) {
                    $this->error("    Failed to migrate media #{$media->id}: " . $e->getMessage());
                    Log::error('Failed to migrate comment media', [
                        'media_id' => $media->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            } else {
                $migratedCount++;
            }
        }

        $this->info("  Total size to migrate: " . $this->formatBytes($totalSize));

        return $migratedCount;
    }
}

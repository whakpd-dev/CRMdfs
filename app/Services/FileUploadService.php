<?php

namespace App\Services;

use App\Models\PendingFileUpload;
use App\Repositories\FileUploadRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class FileUploadService
{
    protected FileUploadRepository $repository;

    public function __construct(FileUploadRepository $repository)
    {
        $this->repository = $repository;
    }

    /**
     * Upload a file and store as pending
     */
    public function uploadPendingFile(UploadedFile $file): array
    {
        try {
            // Store original file info before processing
            $originalName = $file->getClientOriginalName();
            $mimeType = $file->getMimeType();
            $fileSize = $file->getSize();
            $filePath = $file->getPathname(); // Get actual file path

            // Create pending upload record
            $pendingUpload = $this->repository->create([
                'user_id' => Auth::id(),
                'original_filename' => $originalName,
                'mime_type' => $mimeType,
                'file_size' => $fileSize,
                'marked_for_deletion' => false,
            ]);

            // Add file to media library using file path (like EditorUploadService)
            $media = $pendingUpload->addMedia($filePath)
                ->usingFileName($originalName)
                ->toMediaCollection('pending_files');

            return [
                'success' => true,
                'id' => $pendingUpload->id,
                'filename' => $media->file_name,
                'original_filename' => $originalName,
                'mime_type' => $mimeType,
                'size' => $fileSize,
                'url' => $media->getUrl(),
                'is_image' => $this->isImage($mimeType),
                'preview_url' => $this->isImage($mimeType) ? $media->getUrl() : null,
            ];
        } catch (\Exception $e) {
            Log::error('Failed to upload pending file: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Ошибка загрузки файла',
            ];
        }
    }

    /**
     * Mark file for deletion
     */
    public function markFileForDeletion(int $id): bool
    {
        try {
            return $this->repository->markForDeletion($id);
        } catch (\Exception $e) {
            Log::error('Failed to mark file for deletion: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Finalize pending files and attach to model
     */
    public function finalizeFiles(array $pendingFileIds, $model, string $collection = 'tasks'): int
    {
        $count = 0;
        $pendingUploads = $this->repository->findByIds($pendingFileIds);

        foreach ($pendingUploads as $pendingUpload) {
            try {
                // Get the media from pending upload
                $media = $pendingUpload->getFirstMedia('pending_files');

                if ($media) {
                    // Copy file to final model
                    $model->addMedia($media->getPath())
                        ->usingFileName($media->file_name)
                        ->toMediaCollection($collection);

                    $count++;
                }

                // Delete pending upload record and file
                $this->repository->delete($pendingUpload->id);
            } catch (\Exception $e) {
                Log::error('Failed to finalize file', [
                    'pending_upload_id' => $pendingUpload->id ?? 'unknown',
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $count;
    }

    /**
     * Cleanup abandoned files (older than specified hours or marked for deletion)
     */
    public function cleanupAbandonedFiles(int $hours = 24, bool $dryRun = false): int
    {
        try {
            $abandonedUploads = $this->repository->getAbandonedUploads($hours);

            if ($abandonedUploads->isEmpty()) {
                Log::info('No abandoned uploads found', ['hours' => $hours]);
                return 0;
            }

            Log::info('Found abandoned uploads', [
                'count' => $abandonedUploads->count(),
                'hours' => $hours,
                'ids' => $abandonedUploads->pluck('id')->toArray(),
            ]);

            if ($dryRun) {
                return $abandonedUploads->count();
            }

            return $this->repository->deleteMultiple($abandonedUploads);
        } catch (\Exception $e) {
            Log::error('Failed to cleanup abandoned files: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Get pending file details
     */
    public function getPendingFileDetails(int $id): ?array
    {
        $pendingUpload = $this->repository->findById($id);

        if (!$pendingUpload) {
            return null;
        }

        $media = $pendingUpload->getFirstMedia('pending_files');

        if (!$media) {
            return null;
        }

        return [
            'id' => $pendingUpload->id,
            'filename' => $media->file_name,
            'original_filename' => $pendingUpload->original_filename,
            'mime_type' => $pendingUpload->mime_type,
            'size' => $pendingUpload->file_size,
            'url' => $media->getUrl(),
            'is_image' => $this->isImage($pendingUpload->mime_type),
            'preview_url' => $this->isImage($pendingUpload->mime_type) ? $media->getUrl() : null,
        ];
    }

    /**
     * Check if mime type is an image
     */
    protected function isImage(?string $mimeType): bool
    {
        if (!$mimeType) {
            return false;
        }

        return strpos($mimeType, 'image/') === 0;
    }

    /**
     * Get file icon class based on mime type
     */
    public function getFileIcon(string $mimeType): string
    {
        if ($this->isImage($mimeType)) {
            return 'mdi-file-image';
        }

        if (strpos($mimeType, 'pdf') !== false) {
            return 'mdi-file-pdf-box';
        }

        if (strpos($mimeType, 'word') !== false || strpos($mimeType, 'document') !== false) {
            return 'mdi-file-word';
        }

        if (strpos($mimeType, 'excel') !== false || strpos($mimeType, 'spreadsheet') !== false) {
            return 'mdi-file-excel';
        }

        if (strpos($mimeType, 'zip') !== false || strpos($mimeType, 'compressed') !== false) {
            return 'mdi-folder-zip';
        }

        return 'mdi-file-document';
    }
}

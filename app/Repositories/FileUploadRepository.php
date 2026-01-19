<?php

namespace App\Repositories;

use App\Models\PendingFileUpload;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class FileUploadRepository
{
    /**
     * Create a new pending upload record
     */
    public function create(array $data): PendingFileUpload
    {
        return PendingFileUpload::create($data);
    }

    /**
     * Find pending upload by ID
     */
    public function findById(int $id): ?PendingFileUpload
    {
        return PendingFileUpload::find($id);
    }

    /**
     * Find multiple pending uploads by IDs
     */
    public function findByIds(array $ids): Collection
    {
        return PendingFileUpload::whereIn('id', $ids)->get();
    }

    /**
     * Mark upload for deletion
     */
    public function markForDeletion(int $id): bool
    {
        $upload = $this->findById($id);
        if (!$upload) {
            return false;
        }

        $upload->marked_for_deletion = true;
        return $upload->save();
    }

    /**
     * Delete upload permanently
     */
    public function delete(int $id): bool
    {
        $upload = $this->findById($id);
        if (!$upload) {
            return false;
        }

        $upload->clearMediaCollection('pending_files');
        return $upload->delete();
    }

    /**
     * Get uploads older than specified hours
     */
    public function getOlderThan(int $hours): Collection
    {
        return PendingFileUpload::olderThan($hours)->get();
    }

    /**
     * Get uploads marked for deletion
     */
    public function getMarkedForDeletion(): Collection
    {
        return PendingFileUpload::markedForDeletion()->get();
    }

    /**
     * Get uploads older than hours or marked for deletion
     */
    public function getAbandonedUploads(int $hours = 24): Collection
    {
        return PendingFileUpload::where(function ($query) use ($hours) {
            $query->olderThan($hours)
                ->orWhere('marked_for_deletion', true);
        })->get();
    }

    /**
     * Delete multiple uploads
     */
    public function deleteMultiple(Collection $uploads): int
    {
        $count = 0;
        foreach ($uploads as $upload) {
            try {
                $mediaCount = $upload->getMedia('pending_files')->count();
                $upload->clearMediaCollection('pending_files');

                if ($upload->delete()) {
                    $count++;
                    Log::info('Deleted pending upload', [
                        'id' => $upload->id,
                        'original_filename' => $upload->original_filename,
                        'media_count' => $mediaCount,
                        'created_at' => $upload->created_at,
                    ]);
                }
            } catch (\Exception $e) {
                Log::error('Failed to delete pending upload', [
                    'id' => $upload->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }
        return $count;
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class PendingFileUpload extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

    protected $table = 'pending_file_uploads';

    protected $guarded = [];

    protected $casts = [
        'uploaded_at' => 'datetime',
        'marked_for_deletion' => 'boolean',
    ];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('pending_files')
            ->useDisk('pending_files');
    }

    /**
     * Scope to get files older than specified hours
     */
    public function scopeOlderThan($query, int $hours)
    {
        return $query->where('created_at', '<', now()->subHours($hours));
    }

    /**
     * Scope to get files marked for deletion
     */
    public function scopeMarkedForDeletion($query)
    {
        return $query->where('marked_for_deletion', true);
    }
}

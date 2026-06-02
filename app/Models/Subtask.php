<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Subtask extends Model
{
    protected $fillable = [
        'title',
        'task_id',
        'sort_order',
        'is_completed',
        'requires_media_confirmation',
    ];

    public function task()
    {
        return $this->belongsTo(Task::class);
    }
    
    /**
     * Get all comments for the subtask.
     */
    public function comments()
    {
        return $this->morphMany(Comment::class, 'commentable');
    }
}

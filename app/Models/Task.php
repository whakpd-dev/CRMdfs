<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Task extends Model implements HasMedia
{

    use SoftDeletes, InteractsWithMedia;

    const STATUSES = [
        'created' => 'создано',
        'in_progress' => 'в работе',
        'completed' => 'готово'
    ];

    const PRIORITIES = [
        'low' => 'низкий',
        'medium' => 'средний',
        'high' => 'высокий'
    ];

    protected $fillable = [
        'title',
        'responsible_id',
        'executor_id',
        'description',
        'completion_date',
        'estimated_time', //in minutes
        'status', //created, in progress, completed
        'priority', //low, medium, high
        'result',
        'needs_review',
        'is_reviewed',
        'reviewer_id',
        'review_date',
    ];


    protected $casts = [
        'completion_date' => 'datetime',
        'estimated_time' => 'integer',
        'review_date' => 'datetime',
    ];

    public function responsible()
    {
        return $this->belongsTo(User::class, 'responsible_id');
    }

    public function executor()
    {
        return $this->belongsTo(User::class, 'executor_id');
    }

    public function subtasks()
    {
        return $this->hasMany(Subtask::class, 'task_id');
    }

    public function departments()
    {
        return $this->belongsToMany(Department::class, 'task_department', 'task_id', 'department_id');
    }


    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('tasks')
            ->useDisk('tasks');
    }



    // departments

    // responsible
    // executor
    // subtasks
    // attachments
}

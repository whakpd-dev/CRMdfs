<?php

namespace App\Models;

use App\Filters\HasFilter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Task extends Model implements HasMedia
{
    use HasFilter, InteractsWithMedia, SoftDeletes;

    const STATUSES = [
        'created' => 'создано',
        'in_progress' => 'в работе',
        'testing' => 'проверка',
        'waiting_after_resolution' => 'ожидание после решения',
        'completed' => 'готово',
        'rejected' => 'отклонено',
    ];

    const PRIORITIES = [
        'low' => 'низкий',
        'medium' => 'средний',
        'high' => 'высокий',
    ];

    protected $fillable = [
        'task_number',
        'title',
        'user_id',
        'responsible_id',
        'executor_id',
        'description',
        'completion_date',
        'estimated_time', // in minutes
        'status', // created, in progress, completed
        'priority', // low, medium, high
        'result',
        'needs_review',
        'is_reviewed',
        'reviewer_id',
        'schedule_id',
        'scheduled_for',
        'review_date',
        'reminded_at',
        'overdue_notified_at',
        'completed_at', // when status is completed
        'finished_at', // when status is testing
        'rejected_at', // when status is rejected
        'waiting_after_resolution_at', // when status is waiting_after_resolution
        'completion_status',
        'is_template', // whether this task is a template for recurring tasks
        'task_mode',
        'closed_by',
        'closed_at',
        'responsible_position',
        'responsible_subdivision_id',
    ];

    protected $casts = [
        'task_number' => 'integer',
        'completion_date' => 'datetime',
        'scheduled_for' => 'datetime',
        'completed_at' => 'datetime',
        'finished_at' => 'datetime',
        'estimated_time' => 'integer',
        'review_date' => 'datetime',
        'reminded_at' => 'datetime',
        'overdue_notified_at' => 'datetime',
        'rejected_at' => 'datetime',
        'waiting_after_resolution_at' => 'datetime',
        'completion_status' => 'string',
        'is_template' => 'boolean',
        'closed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Task $task) {
            if (! $task->task_number) {
                $task->task_number = ((int) static::withTrashed()->max('task_number')) + 1;
            }
        });
    }

    public function getDisplayNumberAttribute(): string
    {
        return '№'.($this->task_number ?: $this->id);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function responsible()
    {
        return $this->belongsTo(User::class, 'responsible_id');
    }

    public function responsibleSubdivision()
    {
        return $this->belongsTo(Subdivision::class, 'responsible_subdivision_id');
    }

    /**
     * @deprecated Use observers() relationship instead
     */
    public function executor()
    {
        return $this->belongsTo(User::class, 'executor_id');
    }

    public function responsibles()
    {
        return $this->belongsToMany(User::class, 'task_responsibles')->withTimestamps();
    }

    public function observers()
    {
        return $this->belongsToMany(User::class, 'task_observers', 'task_id', 'user_id')->withTimestamps();
    }

    public function subtasks()
    {
        return $this->hasMany(Subtask::class, 'task_id')->orderBy('sort_order')->orderBy('id');
    }

    public function departments()
    {
        return $this->belongsToMany(Department::class, 'task_department', 'task_id', 'department_id');
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('tasks')
            ->useDisk('tasks');

        $this->addMediaCollection('custom_department_files')
            ->useDisk('custom_department_files');
    }

    public function schedule()
    {
        return $this->hasOne(Schedule::class, 'task_id');
    }

    public function scheduledFrom()
    {
        return $this->belongsTo(Schedule::class, 'schedule_id');
    }

    /**
     * Get all comments for the task.
     */
    public function comments()
    {
        return $this->morphMany(Comment::class, 'commentable');
    }

    public function labels()
    {
        return $this->belongsToMany(TaskLabel::class, 'task_task_label');
    }
}

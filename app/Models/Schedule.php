<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Schedule extends Model
{
    protected $fillable = [
        'cycle',
        'task_id',
        'mode',
        'month_days',
        'week_days',
        'time',
        'timezone',
        'days_to_complete',
        'single_per_branch',
    ];

    protected $casts = [
        'month_days' => 'array',
        'week_days' => 'array',
        'cycle' => 'integer',
        'days_to_complete' => 'integer',
        'single_per_branch' => 'boolean',
    ];

    public function task()
    {
        return $this->belongsTo(Task::class);
    }

    public function scheduledTasks()
    {
        return $this->hasMany(Task::class, 'schedule_id');
    }

    public function scheduleDates()
    {
        return $this->hasMany(ScheduleDate::class);
    }
}

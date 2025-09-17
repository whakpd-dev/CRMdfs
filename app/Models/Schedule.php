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
        'time',
        'timezone',
        'days_to_complete',
    ];

    protected $casts = [
        'month_days' => 'array',
        'cycle' => 'integer',
        'days_to_complete' => 'integer',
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

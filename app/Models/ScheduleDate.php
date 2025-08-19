<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ScheduleDate extends Model
{
    protected $fillable = [
        'schedule_id',
        'run_at',
        'selected',
    ];

    protected $casts = [
        'run_at' => 'datetime', // stored UTC
        'selected' => 'boolean',
    ];

    public function schedule()
    {
        return $this->belongsTo(Schedule::class);
    }
}

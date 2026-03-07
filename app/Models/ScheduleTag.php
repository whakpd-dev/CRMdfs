<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ScheduleTag extends Model
{
    protected $fillable = ['name', 'shift_type', 'color', 'description'];
}

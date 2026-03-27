<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkSchedule extends Model
{
    protected $fillable = ['user_id', 'external_employee_id', 'date', 'shift_start', 'shift_end', 'shift_type', 'source', 'synced_at', 'subdivision_id', 'subdivision_name'];
    protected $casts = ['date' => 'date', 'synced_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subdivision(): BelongsTo
    {
        return $this->belongsTo(Subdivision::class);
    }
}

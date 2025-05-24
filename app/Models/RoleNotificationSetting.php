<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RoleNotificationSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'role_id',
        'notification_type_id',
        'enabled',
    ];

    public function role()
    {
        return $this->belongsTo(\Spatie\Permission\Models\Role::class);
    }

    public function notificationType()
    {
        return $this->belongsTo(NotificationType::class);
    }
}

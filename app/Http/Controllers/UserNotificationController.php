<?php

namespace App\Http\Controllers;

use App\Models\NotificationType;
use App\Models\User;
use App\Models\UserNotificationSetting;
use Illuminate\Http\Request;

class UserNotificationController extends Controller
{
    public function save(Request $request, User $user)
    {
        $data = $request->validate([
            'notifications' => 'array',
            'notifications.*' => 'integer|exists:notification_types,id',
        ]);

        // Clear existing overrides
        UserNotificationSetting::where('user_id', $user->id)->delete();

        // Get all notification types
        $allNotificationTypes = NotificationType::all()->pluck('id')->toArray();
        
        // Insert new overrides
        foreach ($allNotificationTypes as $typeId) {
            $enabled = !empty($data['notifications']) && in_array($typeId, $data['notifications']);
            
            UserNotificationSetting::create([
                'user_id' => $user->id,
                'notification_type_id' => $typeId,
                'enabled' => $enabled,
            ]);
        }
        return back()->with('success', 'Настройки уведомлений пользователя сохранены');
    }
}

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

        // Insert new overrides
        if (!empty($data['notifications'])) {
            foreach ($data['notifications'] as $typeId) {
                UserNotificationSetting::create([
                    'user_id' => $user->id,
                    'notification_type_id' => $typeId,
                    'enabled' => true,
                ]);
            }
        }
        return back()->with('success', 'Настройки уведомлений пользователя сохранены');
    }
}

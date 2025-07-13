<?php

namespace App\Services;

use App\Models\RoleNotificationSetting;
use App\Models\UserNotificationSetting;
use App\Models\NotificationType;
use App\Models\User;

class NotificationService
{
    /**
     * Determine whether a user should receive a given notification type.
     */
    public function userWantsNotification(User $user, string $typeCode): bool
    {
        // todo: temporarily
        // return true;

        $type = NotificationType::where('code', $typeCode)->first();
        if (!$type) {
            return false;
        }

        // Check individual setting
        $userSetting = UserNotificationSetting::where('user_id', $user->id)
            ->where('notification_type_id', $type->id)
            ->first();

        if ($userSetting) {
            return $userSetting->enabled;
        }

        // Get highest-priority role (based on desired priority order array)
        $priority = [
            'Руководитель компании',
            'Руководитель отдела',
            'Администратор',
            'Сотрудник',
            'Super-Admin',
        ];
        $roleName = $user->roles->sortBy(fn($r) => array_search($r->name, $priority))->first()?->name;
        if (!$roleName) {
            return false;
        }

        $setting = RoleNotificationSetting::whereHas('role', fn($q) => $q->where('name', $roleName))
            ->where('notification_type_id', $type->id)
            ->first();

        return $setting?->enabled ?? false;
    }

    /**
     * Fetch users that actually need to be notified out of a given collection.
     */
    public function filterUsers(iterable $users, string $typeCode): array
    {
        $out = [];
        foreach ($users as $user) {
            info($user);
            if ($user && $this->userWantsNotification($user, $typeCode)) {
                $out[] = $user;
            }
        }
        return $out;
    }
}

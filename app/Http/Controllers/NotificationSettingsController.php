<?php

namespace App\Http\Controllers;

use App\Models\NotificationType;
use App\Models\RoleNotificationSetting;
use App\Models\Setting;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

class NotificationSettingsController extends Controller
{
    public function index()
    {
        $types = NotificationType::all();
        $roles = Role::all();
        $settings = [];
        foreach ($roles as $role) {
            $settings[$role->id] = RoleNotificationSetting::where('role_id', $role->id)
                ->pluck('enabled', 'notification_type_id');
        }
        $reminderValue = Setting::get('reminder_value', 1);
        $reminderUnit  = Setting::get('reminder_unit', 'days');
        return view('notifications.settings', compact('types', 'roles', 'settings', 'reminderValue', 'reminderUnit'));
    }

    public function saveReminder(Request $request)
    {
        $data = $request->validate([
            'value' => 'required|integer|min:1',
            'unit'  => 'required|in:days,hours',
        ]);
        Setting::set('reminder_value', $data['value']);
        Setting::set('reminder_unit', $data['unit']);
        return back()->with('success', 'Настройка напоминаний сохранена');
    }

    public function toggleRoleSetting(Request $request)
    {
        $data = $request->validate([
            'role_id' => 'required|integer|exists:roles,id',
            'type_id' => 'required|integer|exists:notification_types,id',
            'enabled' => 'required|boolean',
        ]);
        RoleNotificationSetting::updateOrCreate([
            'role_id' => $data['role_id'],
            'notification_type_id' => $data['type_id'],
        ], [
            'enabled' => $data['enabled'],
        ]);
        return response()->json(['status' => 'ok']);
    }
}

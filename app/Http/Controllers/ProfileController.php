<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function edit()
    {
        $user = auth()->user();
        $user->load('notificationSettings');

        $notificationTypes = \App\Models\NotificationType::all();

        return view('profile.settings', compact('user', 'notificationTypes'));
    }

    public function update(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'name' => 'required|string|max:255',
            'surname' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'avatar' => 'nullable|image|mimes:jpeg,png|max:5120',
            'current_password' => 'nullable|required_with:new_password',
            'new_password' => ['nullable', 'confirmed', Password::min(6)],
        ]);

        $user->name = $request->input('name');
        $user->surname = $request->input('surname');
        $user->email = $request->input('email');
        $user->phone = $request->input('phone');

        if ($request->filled('current_password')) {
            if (!Hash::check($request->input('current_password'), $user->password)) {
                return back()->withErrors(['current_password' => 'Текущий пароль неверный'])->withInput();
            }
            $user->password = Hash::make($request->input('new_password'));
        }

        $user->save();

        if ($request->hasFile('avatar')) {
            $user->addImage($request->file('avatar'));
        }

        // Save notification preferences
        if ($request->has('notifications')) {
            $enabledTypes = $request->input('notifications', []);
            $allTypes = \App\Models\NotificationType::pluck('slug')->toArray();

            foreach ($allTypes as $slug) {
                \App\Models\UserNotificationSetting::updateOrCreate(
                    ['user_id' => $user->id, 'notification_type_slug' => $slug],
                    ['enabled' => in_array($slug, $enabledTypes)]
                );
            }
        }

        return back()->with('success', 'Настройки профиля обновлены');
    }
}

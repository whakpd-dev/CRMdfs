<?php

namespace App\Http\Controllers;

use App\Services\BirthdayVisibilityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function __construct(
        private readonly BirthdayVisibilityService $birthdayVisibility
    ) {
        $this->middleware('auth');
    }

    public function edit()
    {
        $user = auth()->user();
        $user->load(['notificationSettings', 'birthdayBranches']);

        $notificationTypes = \App\Models\NotificationType::all();
        $canConfigureBirthdayBranches = $this->birthdayVisibility->canConfigureBirthdayBranches($user);
        $branchSelectionTree = $canConfigureBirthdayBranches
            ? $this->birthdayVisibility->getBranchSelectionTree()
            : collect();
        $selectedBranchIds = $user->birthdayBranches->pluck('id')->all();
        $allowedBranchIds = $canConfigureBirthdayBranches
            ? $this->birthdayVisibility->getSelectableSubdivisionIds()
            : [];

        return view('profile.settings', compact(
            'user',
            'notificationTypes',
            'canConfigureBirthdayBranches',
            'branchSelectionTree',
            'selectedBranchIds',
            'allowedBranchIds'
        ));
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
            'birthday_branch_ids' => 'nullable|array',
            'birthday_branch_ids.*' => [
                'integer',
                Rule::exists('subdivisions', 'id'),
            ],
        ]);

        $allowedBranchIds = $this->birthdayVisibility->getSelectableSubdivisionIds();
        $branchIds = $this->birthdayVisibility->canConfigureBirthdayBranches($user)
            ? collect($request->input('birthday_branch_ids', []))
                ->map(fn ($id) => (int) $id)
                ->filter(fn ($id) => in_array($id, $allowedBranchIds, true))
                ->unique()
                ->values()
                ->all()
            : [];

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
            $enabledIds = $request->input('notifications', []);
            $allTypes = \App\Models\NotificationType::all();

            foreach ($allTypes as $type) {
                \App\Models\UserNotificationSetting::updateOrCreate(
                    ['user_id' => $user->id, 'notification_type_id' => $type->id],
                    ['enabled' => in_array($type->id, $enabledIds)]
                );
            }
        }

        $user->birthdayBranches()->sync($branchIds);

        return back()->with('success', 'Настройки профиля обновлены');
    }
}

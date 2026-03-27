<?php

namespace App\Services;

use App\Models\AccessSetting;
use App\Models\RoleAccessSetting;
use App\Models\User;
use Spatie\Permission\Models\Role;

class AccessSettingService
{
    /**
     * Get all access settings for a specific role
     *
     * @param int $roleId
     * @return array
     */
    public function getRoleSettings(int $roleId): array
    {
        $role = Role::findOrFail($roleId);
        $settings = RoleAccessSetting::where('role_id', $roleId)
            ->get()
            ->keyBy('setting_name');
        
        $result = [];
        foreach ($this->getAvailableSettings() as $settingName) {
            $result[] = [
                'name' => $settingName,
                'value' => isset($settings[$settingName]) ? (bool)$settings[$settingName]->value : false
            ];
        }
        
        return [
            'role' => $role->name,
            'settings' => $result
        ];
    }
    
    /**
     * Update a role's access setting
     *
     * @param int $roleId
     * @param string $settingName
     * @param bool $value
     * @return void
     */
    public function updateRoleSetting(int $roleId, string $settingName, bool $value): void
    {
        RoleAccessSetting::updateOrCreate([
            'role_id' => $roleId,
            'setting_name' => $settingName,
        ], [
            'value' => $value,
        ]);
    }
    
    /**
     * Get user's access settings
     *
     * @param User $user
     * @return array
     */
    public function getUserSettings(User $user): array
    {
        $settings = AccessSetting::where('user_id', $user->id)
            ->get()
            ->keyBy('setting_name');
        
        $result = [];
        foreach ($this->getAvailableSettings() as $settingName) {
            $result[$settingName] = isset($settings[$settingName]) ? (bool)$settings[$settingName]->value : null;
        }
        
        return $result;
    }
    
    /**
     * Update user's access settings
     *
     * @param User $user
     * @param array $settings
     * @return void
     */
    public function updateUserSettings(User $user, array $settings): void
    {
        foreach ($settings as $settingName => $value) {
            if (in_array($settingName, $this->getAvailableSettings())) {
                AccessSetting::updateOrCreate([
                    'user_id' => $user->id,
                    'setting_name' => $settingName,
                ], [
                    'value' => $value,
                ]);
            }
        }
    }
    
    /**
     * Get effective access settings for a user
     * If user has custom settings, use those, otherwise use role settings
     *
     * @param User $user
     * @return array
     */
    public function getEffectiveUserSettings(User $user): array
    {
        $userSettings = $this->getUserSettings($user);
        $roleSettings = [];
        
        // Get the user's highest priority role
        $role = $user->roles->first();
        if ($role) {
            $roleSettingsData = $this->getRoleSettings($role->id);
            foreach ($roleSettingsData['settings'] as $setting) {
                $roleSettings[$setting['name']] = $setting['value'];
            }
        }
        
        // Merge role settings with user settings (user settings take precedence)
        $effectiveSettings = [];
        foreach ($this->getAvailableSettings() as $settingName) {
            $effectiveSettings[$settingName] = 
                $userSettings[$settingName] ?? $roleSettings[$settingName] ?? false;
        }
        
        return $effectiveSettings;
    }
    
    /**
     * Check if a user has a specific access permission
     *
     * @param User $user
     * @param string $settingName
     * @return bool
     */
    public function userHasAccess(?User $user, string $settingName): bool
    {
        if ($user === null) {
            return false;
        }

        if (!in_array($settingName, $this->getAvailableSettings())) {
            return false;
        }

        $settings = $this->getEffectiveUserSettings($user);

        return $settings[$settingName] ?? false;
    }
    
    /**
     * Get list of all available access settings
     *
     * @return array
     */
    public function getAvailableSettings(): array
    {
        return [
            'edit_departments',
            'edit_tasks',
            'complete_tasks',
        ];
    }
}

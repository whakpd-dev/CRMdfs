<?php

namespace App\Repositories;

use App\Models\AccessSetting;
use App\Models\RoleAccessSetting;
use App\Models\User;
use Spatie\Permission\Models\Role;

class AccessSettingRepository
{
    /**
     * Get all role access settings
     *
     * @param int $roleId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getRoleSettings(int $roleId)
    {
        return RoleAccessSetting::where('role_id', $roleId)->get();
    }
    
    /**
     * Get a specific role access setting
     *
     * @param int $roleId
     * @param string $settingName
     * @return RoleAccessSetting|null
     */
    public function getRoleSetting(int $roleId, string $settingName): ?RoleAccessSetting
    {
        return RoleAccessSetting::where('role_id', $roleId)
            ->where('setting_name', $settingName)
            ->first();
    }
    
    /**
     * Update or create a role access setting
     *
     * @param int $roleId
     * @param string $settingName
     * @param bool $value
     * @return RoleAccessSetting
     */
    public function updateOrCreateRoleSetting(int $roleId, string $settingName, bool $value): RoleAccessSetting
    {
        return RoleAccessSetting::updateOrCreate(
            ['role_id' => $roleId, 'setting_name' => $settingName],
            ['value' => $value]
        );
    }
    
    /**
     * Get all user access settings
     *
     * @param int $userId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getUserSettings(int $userId)
    {
        return AccessSetting::where('user_id', $userId)->get();
    }
    
    /**
     * Get a specific user access setting
     *
     * @param int $userId
     * @param string $settingName
     * @return AccessSetting|null
     */
    public function getUserSetting(int $userId, string $settingName): ?AccessSetting
    {
        return AccessSetting::where('user_id', $userId)
            ->where('setting_name', $settingName)
            ->first();
    }
    
    /**
     * Update or create a user access setting
     *
     * @param int $userId
     * @param string $settingName
     * @param bool $value
     * @return AccessSetting
     */
    public function updateOrCreateUserSetting(int $userId, string $settingName, bool $value): AccessSetting
    {
        return AccessSetting::updateOrCreate(
            ['user_id' => $userId, 'setting_name' => $settingName],
            ['value' => $value]
        );
    }
    
    /**
     * Delete a user access setting
     *
     * @param int $userId
     * @param string $settingName
     * @return bool
     */
    public function deleteUserSetting(int $userId, string $settingName): bool
    {
        return AccessSetting::where('user_id', $userId)
            ->where('setting_name', $settingName)
            ->delete();
    }
}

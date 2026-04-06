<?php

namespace Tests\Unit;

use App\Models\AccessSetting;
use App\Models\RoleAccessSetting;
use App\Models\User;
use App\Services\AccessSettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * @group database
 */
class AccessSettingServiceTest extends TestCase
{
    use RefreshDatabase;

    protected $accessSettingService;
    protected $user;
    protected $role;
    protected $availableSettings = ['edit_departments', 'edit_tasks', 'complete_tasks'];

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create the service
        $this->accessSettingService = app(AccessSettingService::class);
        
        // Create a role
        $this->role = Role::create(['name' => 'Сотрудник']);
        
        // Create role access settings
        foreach ($this->availableSettings as $index => $setting) {
            // Make different settings for testing (true, false, true)
            $value = $index !== 1;
            
            RoleAccessSetting::create([
                'role_id' => $this->role->id,
                'setting_name' => $setting,
                'value' => $value
            ]);
        }
        
        // Create a user with the role
        $this->user = User::factory()->create();
        $this->user->assignRole('Сотрудник');
    }

    /** @test */
    public function it_returns_available_access_settings()
    {
        $settings = $this->accessSettingService->getAvailableSettings();
        $this->assertEquals($this->availableSettings, $settings);
    }

    /** @test */
    public function it_gets_role_access_settings()
    {
        $settings = $this->accessSettingService->getRoleSettings($this->role->id);
        
        $this->assertCount(count($this->availableSettings), $settings);
        $this->assertEquals(true, $settings['edit_departments']);
        $this->assertEquals(false, $settings['edit_tasks']);
        $this->assertEquals(true, $settings['complete_tasks']);
    }

    /** @test */
    public function it_updates_role_access_settings()
    {
        // Update a setting
        $this->accessSettingService->updateRoleSetting($this->role->id, 'edit_tasks', true);
        
        // Check that the setting was updated
        $settings = $this->accessSettingService->getRoleSettings($this->role->id);
        $this->assertEquals(true, $settings['edit_tasks']);
        
        // Update it back
        $this->accessSettingService->updateRoleSetting($this->role->id, 'edit_tasks', false);
        
        // Check that the setting was updated again
        $settings = $this->accessSettingService->getRoleSettings($this->role->id);
        $this->assertEquals(false, $settings['edit_tasks']);
    }

    /** @test */
    public function it_gets_user_access_settings()
    {
        // Create user settings that differ from role settings
        AccessSetting::create([
            'user_id' => $this->user->id,
            'setting_name' => 'edit_departments',
            'value' => false // Role setting is true
        ]);
        
        AccessSetting::create([
            'user_id' => $this->user->id,
            'setting_name' => 'edit_tasks',
            'value' => true // Role setting is false
        ]);
        
        // Don't create a setting for 'complete_tasks' to test fallback to role setting
        
        // Get user settings
        $settings = $this->accessSettingService->getUserSettings($this->user->id);
        
        // Check that user settings override role settings where they exist
        $this->assertEquals(false, $settings['edit_departments']); // User setting (false) overrides role setting (true)
        $this->assertEquals(true, $settings['edit_tasks']); // User setting (true) overrides role setting (false)
        $this->assertEquals(true, $settings['complete_tasks']); // Falls back to role setting (true)
    }

    /** @test */
    public function it_updates_user_access_settings()
    {
        // Update a user setting
        $this->accessSettingService->updateUserSetting($this->user->id, 'edit_departments', false);
        
        // Check that the setting was created and has the correct value
        $setting = AccessSetting::where('user_id', $this->user->id)
            ->where('setting_name', 'edit_departments')
            ->first();
            
        $this->assertNotNull($setting);
        $this->assertEquals(false, $setting->value);
        
        // Update the setting
        $this->accessSettingService->updateUserSetting($this->user->id, 'edit_departments', true);
        
        // Check that the setting was updated
        $setting->refresh();
        $this->assertEquals(true, $setting->value);
    }

    /** @test */
    public function it_checks_user_access_correctly()
    {
        // Create user settings
        AccessSetting::create([
            'user_id' => $this->user->id,
            'setting_name' => 'edit_departments',
            'value' => false // Override role setting (true)
        ]);
        
        // Don't create settings for 'edit_tasks' and 'complete_tasks' to test fallback to role settings
        
        // Check access based on user settings
        $this->assertFalse($this->accessSettingService->checkUserAccess($this->user->id, 'edit_departments'));
        
        // Check access based on role settings
        $this->assertFalse($this->accessSettingService->checkUserAccess($this->user->id, 'edit_tasks')); // Role setting is false
        $this->assertTrue($this->accessSettingService->checkUserAccess($this->user->id, 'complete_tasks')); // Role setting is true
        
        // Check access for non-existent setting
        $this->assertFalse($this->accessSettingService->checkUserAccess($this->user->id, 'non_existent_setting'));
    }
}

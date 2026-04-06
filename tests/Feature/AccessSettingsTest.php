<?php

namespace Tests\Feature;

use App\Models\AccessSetting;
use App\Models\RoleAccessSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * @group database
 */
class AccessSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected $admin;
    protected $role;
    protected $availableSettings = ['edit_departments', 'edit_tasks', 'complete_tasks'];

    protected function setUp(): void
    {
        parent::setUp();

        // Create a role
        $this->role = Role::create(['name' => 'Администратор']);
        
        // Create an admin user
        $this->admin = User::factory()->create();
        $this->admin->assignRole('Администратор');
        
        // Create default role access settings
        foreach ($this->availableSettings as $setting) {
            RoleAccessSetting::create([
                'role_id' => $this->role->id,
                'setting_name' => $setting,
                'value' => true
            ]);
        }
    }

    /** @test */
    public function admin_can_view_access_settings_page()
    {
        $response = $this->actingAs($this->admin)->get(route('access.settings'));
        $response->assertStatus(200);
        $response->assertViewIs('access.settings');
        $response->assertViewHas('roles');
        $response->assertViewHas('settings');
        $response->assertViewHas('availableSettings');
    }

    /** @test */
    public function admin_can_toggle_role_access_setting()
    {
        $settingName = 'edit_departments';
        
        // Toggle setting to false
        $response = $this->actingAs($this->admin)
            ->postJson(route('access.role.toggle'), [
                'role_id' => $this->role->id,
                'setting_name' => $settingName,
                'value' => false
            ]);
        
        $response->assertStatus(200);
        $this->assertFalse(RoleAccessSetting::where('role_id', $this->role->id)
            ->where('setting_name', $settingName)
            ->first()
            ->value);
        
        // Toggle setting back to true
        $response = $this->actingAs($this->admin)
            ->postJson(route('access.role.toggle'), [
                'role_id' => $this->role->id,
                'setting_name' => $settingName,
                'value' => true
            ]);
        
        $response->assertStatus(200);
        $this->assertTrue(RoleAccessSetting::where('role_id', $this->role->id)
            ->where('setting_name', $settingName)
            ->first()
            ->value);
    }

    /** @test */
    public function admin_can_get_role_access_settings()
    {
        $response = $this->actingAs($this->admin)
            ->getJson(route('access.role.settings', ['roleId' => $this->role->id]));
        
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'role',
            'settings' => [
                '*' => ['name', 'value']
            ]
        ]);
        
        $settings = $response->json('settings');
        $this->assertCount(count($this->availableSettings), $settings);
        
        foreach ($settings as $setting) {
            $this->assertTrue(in_array($setting['name'], $this->availableSettings));
            $this->assertTrue($setting['value']);
        }
    }

    /** @test */
    public function admin_can_get_roles_list()
    {
        $response = $this->actingAs($this->admin)
            ->getJson(route('access.roles.list'));
        
        $response->assertStatus(200);
        $response->assertJsonStructure([
            '*' => ['id', 'name']
        ]);
        
        $roles = $response->json();
        $this->assertNotEmpty($roles);
        $roleNames = array_column($roles, 'name');
        $this->assertContains($this->role->name, $roleNames);
    }

    /** @test */
    public function user_access_settings_are_saved_when_creating_user()
    {
        $userData = [
            'name' => 'Test User',
            'surname' => 'Test Surname',
            'username' => 'testuser',
            'email' => 'test@example.com',
            'password' => 'password123',
            'roles' => [$this->role->id],
            'departments' => [],
            'status' => 'active',
            'access_settings' => ['edit_departments', 'complete_tasks'] // Only select 2 of 3 settings
        ];
        
        $response = $this->actingAs($this->admin)
            ->post(route('users.store'), $userData);
        
        $response->assertRedirect(route('users.index'));
        
        $user = User::where('username', 'testuser')->first();
        $this->assertNotNull($user);
        
        // Check that access settings were saved correctly
        $this->assertTrue($user->accessSettings()->where('setting_name', 'edit_departments')->first()->value);
        $this->assertFalse($user->accessSettings()->where('setting_name', 'edit_tasks')->first()->value);
        $this->assertTrue($user->accessSettings()->where('setting_name', 'complete_tasks')->first()->value);
    }

    /** @test */
    public function user_access_settings_are_updated_when_editing_user()
    {
        // Create a user with initial access settings
        $user = User::factory()->create();
        $user->assignRole($this->role);
        
        foreach ($this->availableSettings as $setting) {
            AccessSetting::create([
                'user_id' => $user->id,
                'setting_name' => $setting,
                'value' => true
            ]);
        }
        
        // Update the user with different access settings
        $userData = [
            'name' => $user->name,
            'surname' => $user->surname,
            'username' => $user->username,
            'email' => $user->email,
            'roles' => [$this->role->id],
            'departments' => [],
            'status' => 'active',
            'access_settings' => ['edit_tasks'] // Only select 1 of 3 settings
        ];
        
        $response = $this->actingAs($this->admin)
            ->put(route('users.update', $user->id), $userData);
        
        $response->assertRedirect(route('users.index'));
        
        // Refresh user from database
        $user->refresh();
        
        // Check that access settings were updated correctly
        $this->assertFalse($user->accessSettings()->where('setting_name', 'edit_departments')->first()->value);
        $this->assertTrue($user->accessSettings()->where('setting_name', 'edit_tasks')->first()->value);
        $this->assertFalse($user->accessSettings()->where('setting_name', 'complete_tasks')->first()->value);
    }
}

<?php

namespace App\Http\Controllers;

use App\Services\AccessSettingService;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

class AccessSettingsController extends Controller
{
    protected $accessSettingService;
    
    public function __construct(AccessSettingService $accessSettingService)
    {
        $this->accessSettingService = $accessSettingService;
    }
    
    /**
     * Display the access settings page
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $roles = Role::all();
        $settings = [];
        $availableSettings = $this->accessSettingService->getAvailableSettings();
        
        // Get settings for each role
        foreach ($roles as $role) {
            $roleSettings = $this->accessSettingService->getRoleSettings($role->id);
            $settings[$role->id] = [];
            
            foreach ($roleSettings['settings'] as $setting) {
                $settings[$role->id][$setting['name']] = $setting['value'];
            }
        }
        
        return view('access.settings', compact('roles', 'settings', 'availableSettings'));
    }
    
    /**
     * Toggle a role's access setting
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function toggleRoleSetting(Request $request)
    {
        $data = $request->validate([
            'role_id' => 'required|integer|exists:roles,id',
            'setting_name' => 'required|string',
            'value' => 'required|boolean',
        ]);
        
        $this->accessSettingService->updateRoleSetting(
            $data['role_id'],
            $data['setting_name'],
            $data['value']
        );
        
        return response()->json(['status' => 'ok']);
    }
    
    /**
     * Get access settings for a specific role
     *
     * @param Request $request
     * @param int $roleId
     * @return \Illuminate\Http\JsonResponse
     */
    public function getRoleSettings(Request $request, $roleId)
    {
        $settings = $this->accessSettingService->getRoleSettings($roleId);
        return response()->json($settings);
    }
    
    /**
     * Get a simple list of all roles with their IDs and names
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getRolesList()
    {
        $roles = Role::select('id', 'name')->get();
        return response()->json($roles);
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Models\Dealership;
use App\Models\Department;
use App\Models\Subdivision;
use App\Models\User;
use App\Traits\SubdivisionAccess;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    use SubdivisionAccess;
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $currentUser = User::find(Auth::id());
        $isAdmin = $this->isAdmin();

        if ($isAdmin) {
            $departments = Department::all()->sortBy('ancestor_names')->values();
        } else {
            $departments = $currentUser->departments()->get()->sortBy('ancestor_names')->values();
        }

        $subdivisions = $this->getVisibleSubdivisions();
        $positions = User::withTrashed()
            ->whereNotNull('position')
            ->where('position', '!=', '')
            ->distinct()
            ->orderBy('position')
            ->pluck('position');

        return view('users.index', compact('departments', 'subdivisions', 'positions', 'isAdmin'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $roles = Role::where('name', '!=', 'Super-Admin')->get();
        $departments = Department::all()->sortBy('ancestor_names')->values();
        $subdivisions = Subdivision::orderBy('name')->get();
        $currentUser = User::find(Auth::id());
        $canEditAll = $currentUser->hasRole('Super-Admin') || $currentUser->hasRole('Администратор');
        
        // Set default role "Сотрудник" for new users
        $defaultRole = Role::where('name', 'Сотрудник')->first();
        $defaultRoleId = $defaultRole ? [$defaultRole->id] : [];

        $allUsers = User::orderBy('name')->orderBy('surname')->get(['id', 'name', 'surname']);
        
        return view('users.form', compact('roles', 'departments', 'subdivisions', 'canEditAll', 'defaultRoleId', 'allUsers'));
    }

    /**
     * administrator a newly created resource in storage.
     */
    public function store(UserRequest $request)
    {
        // if ($request->user()->cannot('create_administrators')) {
        //     abort(403);
        // }
        $data = $request->validated();
        $roles = Role::whereIn('id', $data['roles'])->get();
        $user = User::create($data);
        $user->update([
            'password' => Hash::make($request->password),
        ]);

        $user->syncRoles($roles->pluck('name')->toArray());
        $user->departments()->attach($data['departments']);

        // save notification overrides
        // Get all notification types
        $allNotificationTypes = \App\Models\NotificationType::all()->pluck('id')->toArray();

        // Insert notification settings for all types
        foreach ($allNotificationTypes as $typeId) {
            $enabled = $request->filled('notifications') && in_array($typeId, $request->notifications);

            \App\Models\UserNotificationSetting::create([
                'user_id' => $user->id,
                'notification_type_id' => $typeId,
                'enabled' => $enabled,
            ]);
        }

        // Save access settings
        $availableSettings = ['edit_departments', 'edit_tasks', 'complete_tasks'];

        // Insert access settings for all available settings
        foreach ($availableSettings as $settingName) {
            $value = $request->filled('access_settings') && in_array($settingName, $request->access_settings);

            \App\Models\AccessSetting::create([
                'user_id' => $user->id,
                'setting_name' => $settingName,
                'value' => $value,
            ]);
        }

        if (isset($data['image'])) {
            $user->addImage($data['image']);
        }

        if ($data['status'] == 'fired') {
            $user->delete();
        }

        return redirect()->route('users.index')->with('success', 'Пользователь создан');
    }

    /**
     * Display the specified resource.
     */
    public function show(User $user)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(User $user)
    {
        $currentUser = User::find(Auth::id());
        $isAdmin = $currentUser->hasRole('Super-Admin') || $currentUser->hasRole('Администратор');
        // dd($isAdmin);
        // Non-admins can only edit themselves
        if (!$isAdmin && $user->id !== $currentUser->id) {
            abort(403, 'Недостаточно прав для редактирования этого пользователя');
        }

        $roles = Role::where('name', '!=', 'Super-Admin')->get();

        // Get departments based on user role
        if ($isAdmin) {
            $departments = Department::all()->sortBy('ancestor_names')->values();
        } else {
            $departments = $currentUser->departments()->get()->sortBy('ancestor_names')->values();
        }

        $subdivisions = Subdivision::orderBy('name')->get();

        // Pass permission information to the view
        $canEditAll = $isAdmin;
        $isEditingSelf = $user->id === $currentUser->id;

        return view('users.form', compact('user', 'roles', 'departments', 'subdivisions', 'canEditAll', 'isEditingSelf'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UserRequest $request, User $user)
    {
        $currentUser = User::find(Auth::id());
        $isAdmin = $currentUser->hasRole('Super-Admin') || $currentUser->hasRole('Администратор');

        // Permission check - non-admins can only edit themselves
        if (!$isAdmin && $user->id !== $currentUser->id) {
            abort(403, 'Недостаточно прав для редактирования этого пользователя');
        }

        $data = $request->validated();


        // For non-admins editing themselves, allow image, password, notifications, but not roles, departments, status, etc.
        if (!$isAdmin && $user->id === $currentUser->id) {
            $restrictedFields = ['roles', 'departments', 'status', 'surname', 'name', 'middle_name', 'birth_date', 'phone', 'email', 'position', 'username', 'date_of_entry', 'subdivision_id', 'access_settings'];
            $data = array_diff_key($data, array_flip($restrictedFields));
        }

        // Only process roles if they exist in data (admins only)
        if (isset($data['roles'])) {
            $roles = Role::whereIn('id', $data['roles'])->get();
        }

        // update basic data except notifications
        $basicData = collect($data)->except(['notifications'])->all();
        $user->update($basicData);
        if ($request->password) {
            $user->update([
                'password' => Hash::make($request->password)
            ]);
        }

        // Handle image separately
        if (isset($data['image'])) {
            // Only process if it's a new image (base64)
            if (str_starts_with($data['image'], 'data:image')) {
                $user->addImage($data['image']);
            }
            unset($data['image']);
        }

        // Only sync departments and roles if they exist in data (admins only)
        if (isset($data['departments'])) {
            $user->departments()->sync($data['departments']);
        }
        if (isset($roles)) {
            $user->syncRoles($roles->pluck('name')->toArray());
        }

        // sync notification overrides

        // Get all notification types
        $allNotificationTypes = \App\Models\NotificationType::all()->pluck('id')->toArray();

        // Delete existing notification settings
        \App\Models\UserNotificationSetting::where('user_id', $user->id)->delete();

        // Insert notification settings for all types
        foreach ($allNotificationTypes as $typeId) {
            $enabled = $request->filled('notifications') && in_array($typeId, $request->notifications);

            \App\Models\UserNotificationSetting::create([
                'user_id' => $user->id,
                'notification_type_id' => $typeId,
                'enabled' => $enabled,
            ]);
        }

        // Sync access settings - only for admins or when access_settings is in request
        if ($isAdmin || $request->has('access_settings')) {
            $availableSettings = ['edit_departments', 'edit_tasks', 'complete_tasks'];

            // Delete existing access settings
            \App\Models\AccessSetting::where('user_id', $user->id)->delete();

            // Insert access settings for all available settings
            foreach ($availableSettings as $settingName) {
                $value = $request->filled('access_settings') && in_array($settingName, $request->access_settings);

                \App\Models\AccessSetting::create([
                    'user_id' => $user->id,
                    'setting_name' => $settingName,
                    'value' => $value,
                ]);
            }
        }

        // Handle status changes - only for admins
        if ($isAdmin && isset($data['status'])) {
            if ($data['status'] == 'fired' && !$user->trashed()) {
                $user->delete();
            }

            if ($data['status'] != 'fired' && $user->trashed()) {
                $user->restore();
            }
        }

        return redirect()->route('users.index')->with('success', 'Пользователь успешно отредактирован');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, User $user)
    {
        // if ($request->user()->cannot('delete_administrators')) {
        //     abort(403);
        // }
        $user->delete();
        return redirect()->route('users.index')->with('success', 'Пользователь удален');
    }

    public function list(Request $request)
    {
        $start = $request->get('start', 0);
        $length = $request->get('length', 1);
        $search = $request->get('search', ['value' => null])['value'];
        $name = $request->get('name', null);
        $surname = $request->get('surname', null);
        $middle_name = $request->get('middle_name', null);
        $department_id = $request->get('department_id', null);
        $subdivision_id = $request->get('subdivision_id', null);
        $position = $request->get('position', null);
        $show_fired = filter_var($request->get('show_fired', false), FILTER_VALIDATE_BOOLEAN);
        $page = $start / $length + 1;
        $per_page = $length;

        // Handle DataTable sorting
        $order = $request->get('order', []);
        $columns = $request->get('columns', []);
        $sortColumn = null;
        $sortDirection = 'desc';

        if (!empty($order) && !empty($columns)) {
            $orderColumnIndex = $order[0]['column'] ?? null;
            $sortDirection = $order[0]['dir'] ?? 'desc';

            // Map column indices to database fields
            $columnMap = [
                0 => 'name', // ФИО column
                4 => 'created_at' // Дата создания column
            ];

            if (isset($columnMap[$orderColumnIndex])) {
                $sortColumn = $columnMap[$orderColumnIndex];
            }
        }

        $users = User::when($search, function ($query) use ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%');
                $q->orWhere('username', 'like', '%' . $search . '%');
                $q->orWhere('name', 'like', '%' . $search . '%');
                $q->orWhere('surname', 'like', '%' . $search . '%');
                $q->orWhere('middle_name', 'like', '%' . $search . '%');
                $q->orWhere('phone', 'like', '%' . $search . '%');
                $q->orWhere('email', 'like', '%' . $search . '%');
            });
        })
            ->when($name, function ($query) use ($name) {
                $query->where('name', 'like', '%' . $name . '%');
            })
            ->when($surname, function ($query) use ($surname) {
                $query->where('surname', 'like', '%' . $surname . '%');
            })
            ->when($middle_name, function ($query) use ($middle_name) {
                $query->where('middle_name', 'like', '%' . $middle_name . '%');
            })
            ->when($department_id, function ($query) use ($department_id) {
                $query->whereHas('departments', function ($q) use ($department_id) {
                    $q->where('departments.id', $department_id);
                });
            })
            ->when($subdivision_id, function ($query) use ($subdivision_id) {
                $query->where('subdivision_id', $subdivision_id);
            })
            ->when($position, function ($query) use ($position) {
                $query->where('position', $position);
            })
            ->when($show_fired, function ($query) {
                $query->withTrashed();
            })
            ->when(Auth::check(), function ($query) {
                $visibleUserIds = $this->getVisibleUserIds();
                if ($visibleUserIds !== null) {
                    $query->whereIn('id', $visibleUserIds);
                }
            })
            ->when($sortColumn, function ($query) use ($sortColumn, $sortDirection) {
                $query->orderBy($sortColumn, $sortDirection);
            }, function ($query) {
                // Default sorting when no specific column is sorted
                $query->latest();
            })
            ->paginate($per_page, ['*'], 'page', $page);

        $data = [
            'draw' => $request->get('draw'),
            'recordsTotal' => $users->total(),
            'recordsFiltered' => $users->total(),
            'data' => $this->parseUsers($users)
        ];

        return response()->json($data);
    }

    public function parseUsers($users)
    {
        $currentUser = User::find(Auth::id());
        $isAdmin = $currentUser->hasRole('Super-Admin') || $currentUser->hasRole('Администратор');

        $data = [];
        foreach ($users as $user) {
            $data[] = [
                view('users.components.name-column', compact('user'))->render(),
                // $user->username,
                // view('users.components.image-column', compact('user'))->render(),
                view('users.components.role-column', compact('user'))->render(),
                view('users.components.status-column', compact('user'))->render(),
                $user->telegram_username,
                $user->created_at->format('d.m.Y'),
                view('users.components.individual-settings-column', compact('user'))->render(),
                view('users.components.more-button', compact('user', 'isAdmin', 'currentUser'))->render()
            ];
        }

        return $data;
    }

    public function getDepartments(User $user)
    {
        return response()->json([
            'department_ids' => $user->departments->pluck('id')->toArray(),
        ]);
    }
}

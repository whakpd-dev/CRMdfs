<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\RoleRequest;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        if (auth()->user()->cannot('manage_roles')) {
            abort(403);
        }
        return view('roles.index');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        if (auth()->user()->cannot('manage_roles')) {
            abort(403);
        }
        $permissions = Permission::all();
        return view('roles.create', compact('permissions'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(RoleRequest $request)
    {
        if ($request->user()->cannot('manage_roles')) {
            abort(403);
        }
        $data = $request->validated();
        $permissions = Permission::whereIn('id', $data['permissions'] ?? [])->get();
        $role = Role::create(['name' => $data['name'], 'guard_name' => 'web']);
        $role->syncPermissions($permissions);

        return redirect()->route('roles.index')->with('success', 'Роль успешно создана');
    }

    /**
     * Display the specified resource.
     */
    public function show(Role $role)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Role $role)
    {
        if (auth()->user()->cannot('manage_roles')) {
            abort(403);
        }
        $permissions = Permission::all();

        return view('roles.edit', compact('role', 'permissions'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(RoleRequest $request, Role $role)
    {
        if ($request->user()->cannot('manage_roles')) {
            abort(403);
        }
        $data = $request->validated();
        $permissions = Permission::whereIn('id', $data['permissions'] ?? [])->get();
        $role->update(['name' => $data['name']]);
        $role->syncPermissions($permissions);

        return redirect()->route('roles.index')->with('success', 'Роль успешно обновлена');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Role $role)
    {
        if ($request->user()->cannot('manage_roles')) {
            abort(403);
        }

        $systemRoles = ['Super-Admin', 'Администратор', 'Руководитель компании', 'Руководитель отдела', 'Сотрудник'];
        if (in_array($role->name, $systemRoles)) {
            return redirect()->back()->with('error', 'Нельзя удалить системную роль');
        }

        $role->delete();
        return redirect()->back()->with('success', 'Роль успешно удалена');
    }


    public function list(Request $request)
    {
        $start = $request->get('start', 0);
        $length = $request->get('length', 1);
        $search = $request->get('search', ['value' => null])['value'];
        $page = $start / $length + 1;
        $per_page = $length;

        $roles = Role::when($search, function ($query) use ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%');
            });
        })
            ->where('name', '!=', 'Super-Admin')
            ->latest()
            ->paginate($per_page, ['*'], 'page', $page);

        $data = [
            'draw' => $request->get('draw'),
            'recordsTotal' => $roles->total(),
            'recordsFiltered' => $roles->total(),
            'data' => $this->parseRoles($roles)
        ];

        return response()->json($data);
    }



    public function parseRoles($roles)
    {
        $data = [];
        foreach ($roles as $role) {

            $data[] = [
                view('roles.components.name-column', compact('role'))->render(),
                view('roles.components.permissions-column', compact('role'))->render(),
                view('roles.components.more-button', compact('role'))->render()
            ];
        }

        return $data;
    }
}

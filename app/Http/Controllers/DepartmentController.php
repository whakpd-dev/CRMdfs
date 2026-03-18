<?php

namespace App\Http\Controllers;

use App\Http\Requests\DepartmentRequest;
use App\Models\Department;
use App\Models\User;
use App\Services\AccessSettingService;
use App\Traits\SubdivisionAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DepartmentController extends Controller
{
    use SubdivisionAccess;

    private $accessSettingService;

    public function __construct(AccessSettingService $accessSettingService)
    {
        $this->accessSettingService = $accessSettingService;
    }

    public function index()
    {
        $departments = Department::root()->orderBy('order')->get();

        $visibleUserIds = $this->getVisibleUserIds();
        if ($visibleUserIds !== null) {
            $departments = $this->filterDepartmentsByVisibleUsers($departments, $visibleUserIds);
        }

        $treeview = $this->generateHTMLForDepartmentsTreeView($departments, $this->ancestorIds());

        return view('departments.index', compact('treeview'));
    }

    public function generateHTMLForDepartmentsTreeView($departments, $ids)
    {
        $user = auth()->user();
        $canEditDepartments = $this->accessSettingService->userHasAccess($user, 'edit_departments');

        $html = '';
        foreach ($departments as $department) {
            $html .= '<li class="position-relative">';

            if (in_array($department->id, $ids) && $department->children()->exists()) {
                $html .= '<span class="opened"></span>';
            } else {
                if ($department->children()->exists()) {
                    $html .= '<span class="closed"></span>';
                }
            }

            if ($canEditDepartments) {
                $html .= '<a href="javascript:void(0)" class="btn btn-accept p-1 add_department_btn" title="Добавить доску задач" data-department-id="' . $department->id . '"><img src="' . url('admin/img/folder-plus.svg') . '" alt="add" style="display: block;"></a>';
                $html .= '<a href="javascript:void(0)" class="btn btn-accept p-1 edit_department_btn" title="Редактировать доску задач"
                            data-department-id="' . $department->id . '"
                            data-name="' . $department->name . '">
                            <img src="' . url('admin/img/edit.svg') . '" alt="add" style="display: block;">
                           </a>';

                if (!$department->children()->exists()) {
                    $html .= '<a href="javascript:void(0)" class="btn btn-accept p-1 delete_department_btn" title="Удалить доску задач" data-department-id="' . $department->id . '"><img src="' . url('admin/img/trash.svg') . '" alt="add" style="display: block;"></a>';
                }
            }

            $html .= $department->name;

            // Add eye icon for viewing details (always visible) - positioned after the name
            $html .= ' <a href="javascript:void(0)" class="btn btn-info p-1 view_department_btn ml-2" title="Просмотр деталей" data-department-id="' . $department->id . '"><i data-feather="eye" class="icon-sm text-white"></i></a>';

            // Add move arrow icon (always visible for departments that can be moved)
            if ($canEditDepartments) {
                $html .= ' <a href="javascript:void(0)" class="btn btn-warning p-1 move_department_btn ml-1" title="Переместить доску задач" data-department-id="' . $department->id . '" data-department-name="' . htmlspecialchars($department->name) . '"><i data-feather="move" class="icon-sm text-white"></i></a>';
            }

            if ($department->children()->exists()) {
                $h = '<ul>' . $this->generateHTMLForDepartmentsTreeView($department->children()->orderBy('order')->get(), $ids) . '</ul>';
                $html .= $h;
            }

            $html .= '</li>';
        }
        return $html;
    }

    public function ancestorIds()
    {
        $ids = [];
        $department = Department::find(request()->get('department_id'));

        if ($department == null) {
            return [];
        }

        $ids[] = $department->id;
        while ($department->parent_id != null) {
            $ids[] = $department->parent_id;
            $department = $department->parent;
        }

        return $ids;
    }

    public function store(DepartmentRequest $request)
    {
        $data = $request->validated();

        $data['leaf'] = true;
        $data['root'] = !isset($data['parent_id']);
        $data['order'] = (Department::whereParentId($data['parent_id'])->max('order') ?? 0) + 1;
        
        // Explicitly handle checkbox - set to false if not present in request
        $data['custom_uploader_enabled'] = $request->has('custom_uploader_enabled');

        $department = Department::create($data);

        $department->parent()->update(['leaf' => false]);



        return redirect()->route('departments.index', ['department_id' => $department->id]);
    }

    public function update(DepartmentRequest $request, string $department)
    {
        $department = Department::find($department);

        $data = $request->validated();

        unset($data['parent_id']);

        // Explicitly handle checkbox - set to false if not present in request
        $data['custom_uploader_enabled'] = $request->has('custom_uploader_enabled');

        $department->update($data);

        return redirect()->route('departments.index', ['department_id' => $department->id]);
    }

    /**
     * Display the specified department details.
     */
    public function show(int $id)
    {
        try {
            $department = Department::with(['users.roles', 'children.users.roles'])->find($id);

            if (!$department) {
                return response()->json([
                    'success' => false,
                    'message' => 'Доска задач не найдена',
                ], 404);
            }

            $allUsers = $department->users;

            // Get users from child departments recursively
            foreach ($department->children as $child) {
                $allUsers = $allUsers->merge($this->getAllUsersRecursively($child));
            }

            $headUser = $allUsers->first(function ($user) {
                return $user->roles->contains('name', 'Руководитель отдела');
            });

            $details = [
                'department' => $department,
                'head_user' => $headUser ? [
                    'id' => $headUser->id,
                    'name' => $headUser->name,
                    'email' => $headUser->email,
                    'roles' => $headUser->roles->map(function ($role) {
                        return ['name' => $role->name];
                    }),
                ] : null,
                'users' => $allUsers->map(function ($user) {
                    return [
                        'id' => $user->id,
                        'name' => $user->name,
                        'surname' => $user->surname,
                        'email' => $user->email,
                        'phone' => $user->phone,
                        'position' => $user->position,
                        'role' => $user->getHighestPriorityRole()?->name ?? 'Без роли',
                    ];
                }),
                'total_count' => $allUsers->count(),
            ];

            return response()->json([
                'success' => true,
                'data' => $details,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка при загрузке данных',
            ], 500);
        }
    }


    public function move(Request $request, Department $department)
    {
        $request->validate([
            'new_parent_id' => 'nullable|exists:departments,id',
            'set_as_root' => 'boolean'
        ]);

        $newParentId = $request->input('new_parent_id');
        $setAsRoot = $request->input('set_as_root', false);

        // Prevent moving a department to itself or its descendants
        if ($newParentId && $this->isDescendant($department->id, $newParentId)) {
            return response()->json(['error' => 'Нельзя переместить отдел в свой дочерний отдел'], 422);
        }

        // Update the old parent's leaf status if needed
        $oldParent = $department->parent;

        if ($setAsRoot) {
            $department->parent_id = null;
            $department->root = true;
        } else {
            $department->parent_id = $newParentId;
            $department->root = is_null($newParentId);

            // Update new parent's leaf status
            if ($newParentId) {
                Department::find($newParentId)->update(['leaf' => false]);
            }
        }

        $department->save();

        // Update old parent's leaf status if it has no more children
        if ($oldParent && !$oldParent->children()->exists()) {
            $oldParent->update(['leaf' => true]);
        }

        return response()->json(['success' => true, 'message' => 'Отдел успешно перемещен']);
    }

    public function getForDropdown()
    {
        $departments = Department::with('parent')->get();

        $visibleUserIds = $this->getVisibleUserIds();
        if ($visibleUserIds !== null) {
            $visibleDeptIds = \DB::table('department_user')
                ->whereIn('user_id', $visibleUserIds)
                ->pluck('department_id')
                ->unique()
                ->toArray();
            $departments = $departments->filter(fn($d) => in_array($d->id, $visibleDeptIds));
        }

        $hierarchicalData = $this->buildHierarchicalDropdownData($departments);

        return response()->json($hierarchicalData);
    }

    private function isDescendant($parentId, $childId)
    {
        $child = Department::find($childId);

        while ($child && $child->parent_id) {
            if ($child->parent_id == $parentId) {
                return true;
            }
            $child = $child->parent;
        }

        return false;
    }

    private function buildHierarchicalDropdownData($departments, $parentId = null, $level = 0)
    {
        $result = [];

        foreach ($departments as $department) {
            if ($department->parent_id == $parentId) {
                $prefix = str_repeat('— ', $level);
                $result[] = [
                    'id' => $department->id,
                    'text' => $prefix . $department->name
                ];

                $children = $this->buildHierarchicalDropdownData($departments, $department->id, $level + 1);
                $result = array_merge($result, $children);
            }
        }

        return $result;
    }

    /**
     * Get all users from department and its children recursively.
     */
    private function getAllUsersRecursively(Department $department)
    {
        $users = $department->users;

        foreach ($department->children as $child) {
            $users = $users->merge($this->getAllUsersRecursively($child));
        }

        return $users;
    }

    /**
     * Filter departments collection keeping only those that have at least one visible user
     * (directly or in children).
     */
    private function filterDepartmentsByVisibleUsers($departments, array $visibleUserIds)
    {
        $visibleDeptIds = \DB::table('department_user')
            ->whereIn('user_id', $visibleUserIds)
            ->pluck('department_id')
            ->unique()
            ->toArray();

        $allDeptIds = $this->expandDepartmentAncestors($visibleDeptIds);

        return $departments->filter(fn($d) => in_array($d->id, $allDeptIds));
    }

    /**
     * Given a set of department IDs, expand to include all ancestor IDs
     * so the tree remains properly connected.
     */
    private function expandDepartmentAncestors(array $deptIds): array
    {
        $all = collect($deptIds);
        foreach ($deptIds as $id) {
            $dept = Department::find($id);
            while ($dept && $dept->parent_id) {
                $all->push($dept->parent_id);
                $dept = $dept->parent;
            }
        }
        return $all->unique()->toArray();
    }

    public function destroy(string $department)
    {
        $department = Department::find($department);

        $department->delete();
        return redirect()->back()->with('success', 'Доска задач успешно удалена');
    }

    /**
     * Get custom uploader settings for selected departments.
     */
    public function getCustomUploaderSettings(Request $request)
    {
        $departmentIds = $request->input('department_ids', []);

        if (empty($departmentIds)) {
            return response()->json([
                'enabled' => false,
                'label' => null,
            ]);
        }

        // Check if any of the selected departments has custom uploader enabled
        $department = Department::whereIn('id', $departmentIds)
            ->where('custom_uploader_enabled', true)
            ->first();

        if ($department) {
            return response()->json([
                'enabled' => true,
                'label' => $department->custom_uploader_label ?? 'Загрузите необходимые файлы',
            ]);
        }

        return response()->json([
            'enabled' => false,
            'label' => null,
        ]);
    }
}

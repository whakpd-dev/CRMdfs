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

    protected function assertCanEditDepartments(): void
    {
        if (! $this->accessSettingService->userHasAccess(auth()->user(), 'edit_departments')) {
            abort(403, 'Редактирование досок задач недоступно');
        }
    }

    public function index()
    {
        $allowedBoardIds = $this->getAllowedBoardDepartmentIds();

        $departments = Department::root()->orderBy('order')->get();

        if ($allowedBoardIds !== null) {
            if ($allowedBoardIds === []) {
                $departments = collect();
            } else {
                $departments = $departments->filter(
                    fn (Department $d) => $this->departmentBranchIntersectsAllowed($d, $allowedBoardIds)
                );
            }
        }

        $treeview = $this->generateHTMLForDepartmentsTreeView(
            $departments,
            $this->ancestorIds(),
            $allowedBoardIds
        );

        return view('departments.index', compact('treeview'));
    }

    public function generateHTMLForDepartmentsTreeView($departments, $ids, ?array $allowedBoardIds = null)
    {
        $user = auth()->user();
        $canEditDepartments = $this->accessSettingService->userHasAccess($user, 'edit_departments');

        $html = '';
        foreach ($departments as $department) {
            $html .= '<li class="position-relative">';

            $childCollection = $department->children()->orderBy('order')->get();
            if ($allowedBoardIds !== null) {
                $childCollection = $childCollection->filter(
                    fn (Department $c) => $this->departmentBranchIntersectsAllowed($c, $allowedBoardIds)
                );
            }
            $hasChildren = $childCollection->isNotEmpty();

            if (in_array($department->id, $ids) && $hasChildren) {
                $html .= '<span class="opened"></span>';
            } else {
                if ($hasChildren) {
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

                if (! $hasChildren) {
                    $html .= '<a href="javascript:void(0)" class="btn btn-accept p-1 delete_department_btn" title="Удалить доску задач" data-department-id="' . $department->id . '"><img src="' . url('admin/img/trash.svg') . '" alt="add" style="display: block;"></a>';
                }
            }

            $html .= $department->name;

            $html .= ' <a href="javascript:void(0)" class="btn btn-info p-1 view_department_btn ml-2" title="Просмотр деталей" data-department-id="' . $department->id . '"><i data-feather="eye" class="icon-sm text-white"></i></a>';

            if ($canEditDepartments) {
                $html .= ' <a href="javascript:void(0)" class="btn btn-warning p-1 move_department_btn ml-1" title="Переместить доску задач" data-department-id="' . $department->id . '" data-department-name="' . htmlspecialchars((string) ($department->name ?? ''), ENT_QUOTES, 'UTF-8') . '"><i data-feather="move" class="icon-sm text-white"></i></a>';
            }

            if ($hasChildren) {
                $h = '<ul>' . $this->generateHTMLForDepartmentsTreeView($childCollection, $ids, $allowedBoardIds) . '</ul>';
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
        $seen = [$department->id => true];
        while ($department->parent_id != null) {
            if (isset($seen[$department->parent_id])) {
                break;
            }
            $ids[] = $department->parent_id;
            $seen[$department->parent_id] = true;
            $department = $department->parent;
        }

        return $ids;
    }

    public function store(DepartmentRequest $request)
    {
        $this->assertCanEditDepartments();

        $data = $request->validated();

        $data['leaf'] = true;
        $data['root'] = ! isset($data['parent_id']);
        $data['order'] = (Department::whereParentId($data['parent_id'])->max('order') ?? 0) + 1;

        $data['custom_uploader_enabled'] = $request->has('custom_uploader_enabled');

        $department = Department::create($data);

        $department->parent()->update(['leaf' => false']);

        return redirect()->route('departments.index', ['department_id' => $department->id]);
    }

    public function update(DepartmentRequest $request, string $department)
    {
        $this->assertCanEditDepartments();

        $department = Department::find($department);

        $data = $request->validated();

        unset($data['parent_id']);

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

            if (! $department) {
                return response()->json([
                    'success' => false,
                    'message' => 'Доска задач не найдена',
                ], 404);
            }

            $allowedBoardIds = $this->getAllowedBoardDepartmentIds();
            if ($allowedBoardIds !== null && ! in_array($department->id, $allowedBoardIds, true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Нет доступа',
                ], 403);
            }

            $headUser = $department->users->first(function ($user) {
                return $user->roles->contains('name', 'Руководитель отдела');
            });

            $allUsers = $department->users;

            foreach ($department->children as $child) {
                $allUsers = $allUsers->merge($this->getAllUsersRecursively($child));
            }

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
        if (! $this->accessSettingService->userHasAccess(auth()->user(), 'edit_departments')) {
            return response()->json(['error' => 'Редактирование досок недоступно'], 403);
        }

        $request->validate([
            'new_parent_id' => 'nullable|exists:departments,id',
            'set_as_root' => 'boolean',
        ]);

        $newParentId = $request->input('new_parent_id');
        $setAsRoot = $request->input('set_as_root', false);

        if ($newParentId && $this->isDescendant($department->id, $newParentId)) {
            return response()->json(['error' => 'Нельзя переместить отдел в свой дочерний отдел'], 422);
        }

        $oldParent = $department->parent;

        if ($setAsRoot) {
            $department->parent_id = null;
            $department->root = true;
        } else {
            $department->parent_id = $newParentId;
            $department->root = is_null($newParentId);

            if ($newParentId) {
                Department::find($newParentId)->update(['leaf' => false]);
            }
        }

        $department->save();

        if ($oldParent && ! $oldParent->children()->exists()) {
            $oldParent->update(['leaf' => true]);
        }

        return response()->json(['success' => true, 'message' => 'Отдел успешно перемещен']);
    }

    public function getForDropdown()
    {
        $all = Department::with('parent')->get();
        $allowedBoardIds = $this->getAllowedBoardDepartmentIds();

        if ($allowedBoardIds === null) {
            $departments = $all;
        } elseif ($allowedBoardIds === []) {
            return response()->json([]);
        } else {
            $allowedSet = array_flip($allowedBoardIds);
            $departments = $all->filter(fn ($d) => isset($allowedSet[$d->id]));
        }

        $hierarchicalData = $this->buildHierarchicalDropdownData($departments);

        return response()->json($hierarchicalData);
    }

    private function isDescendant($parentId, $childId)
    {
        $child = Department::find($childId);
        $seen = [];

        while ($child && $child->parent_id) {
            if (isset($seen[$child->id])) {
                break;
            }
            $seen[$child->id] = true;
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
                    'text' => $prefix . $department->name,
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

    public function destroy(string $department)
    {
        $this->assertCanEditDepartments();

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

        $allowedBoardIds = $this->getAllowedBoardDepartmentIds();
        if ($allowedBoardIds !== null) {
            $departmentIds = array_values(array_filter(
                $departmentIds,
                fn ($id) => in_array((int) $id, $allowedBoardIds, true)
            ));
            if ($departmentIds === []) {
                return response()->json([
                    'enabled' => false,
                    'label' => null,
                ]);
            }
        }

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

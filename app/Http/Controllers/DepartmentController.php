<?php

namespace App\Http\Controllers;

use App\Http\Requests\DepartmentRequest;
use App\Models\Department;
use App\Models\User;
use App\Services\AccessSettingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DepartmentController extends Controller
{
    private $accessSettingService;

    public function __construct(AccessSettingService $accessSettingService)
    {
        $this->accessSettingService = $accessSettingService;
    }

    public function index()
    {
        $departments = Department::root()->orderBy('order')->get();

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

        $department = Department::create($data);

        $department->parent()->update(['leaf' => false]);



        return redirect()->route('departments.index', ['department_id' => $department->id]);
    }

    public function update(DepartmentRequest $request, string $department)
    {
        $department = Department::find($department);

        $data = $request->validated();

        unset($data['parent_id']);

        $department->update($data);

        return redirect()->route('departments.index', ['department_id' => $department->id]);
    }

    public function destroy(string $department)
    {
        $department = Department::find($department);

        $department->delete();
        return redirect()->back()->with('success', 'Доска задач успешно удалена');
    }
}

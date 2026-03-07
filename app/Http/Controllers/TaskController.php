<?php

namespace App\Http\Controllers;

use App\Http\Requests\TaskRequest;
use App\Models\Department;
use App\Models\Task;
use App\Models\User;
use App\Models\InternalNotification;
use App\Services\AccessSettingService;
use Illuminate\Http\Request;
use App\Repositories\Task\TaskRepository;
use Exception;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Events\TaskDelegated;

class TaskController extends Controller
{
    protected $taskRepository;
    protected $accessSettingService;

    public function __construct(TaskRepository $taskRepository, AccessSettingService $accessSettingService)
    {
        $this->taskRepository = $taskRepository;
        $this->accessSettingService = $accessSettingService;
    }

    public function index()
    {
        $currentUser = User::find(auth()->id());

        // Check if user has either of admin roles (Super-Admin or Администратор)
        $isAdmin = $currentUser->hasRole('Super-Admin') || $currentUser->hasRole('Администратор');
        // Get all departments if user is admin, otherwise get only user's departments
        if ($isAdmin) {
            $departments = Department::orderBy('name')->get();
        } else {
            $departments = $currentUser->departments()->orderBy('name')->get();
        }

        if ($isAdmin) {
            // Admins see all users
            $users = User::query()->orderBy('name')->get();
        } else {
            // Non-admins see only users from their departments
            $users = User::whereHas('departments', function ($query) use ($currentUser) {
                $query->whereIn('department_id', $currentUser->departments->pluck('id'));
            })->orderBy('name')->get();
        }

        // Mark related notifications as read if task_id is provided in query string
        if (request()->filled('task_id')) {
            InternalNotification::where('user_id', $currentUser->id)
                ->whereNull('read_at')
                ->where('data->task_id', request()->input('task_id'))
                ->update(['read_at' => now()]);
        }

        return view('tasks.index', compact('departments', 'users'));
    }

    public function list(Request $request)
    {
        return $this->taskRepository->list($request);
    }

    /**
     * Get users by department IDs
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getUsersByDepartments(Request $request)
    {
        $currentUser   = User::find(auth()->id());
        $departmentIds = $request->input('department_ids', []);

        // Non-admins see only users belonging to the requested departments (if provided)
        if (empty($departmentIds)) {
            // If no departments provided, fall back to the current user's departments
            $departmentIds = $currentUser->departments->pluck('id')->toArray();
        }

        if (empty($departmentIds)) {
            return response()->json(['users' => []]);
        }

        $users = User::whereHas('departments', function ($query) use ($departmentIds) {
            $query->whereIn('department_id', $departmentIds);
        })->with('roles')->orderBy('name')->get(['id', 'name', 'surname', 'position']);

        return response()->json(['users' => $users]);
    }
    public function create(Request $request)
    {
        $createData = $this->taskRepository->createData();

        if ($request->filled('copy_from')) {
            $source = Task::with(['departments', 'observers', 'subtasks', 'schedule.scheduleDates'])
                ->find($request->input('copy_from'));
            if ($source) {
                $createData['copySource'] = $source;
            }
        }

        return view('tasks.form', $createData);
    }

    public function store(TaskRequest $request)
    {
        try {
            $this->taskRepository->store($request);
            return redirect()->route('tasks.index')->with('success', 'Задача успешно создана');
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        }
    }

    public function edit(Task $task)
    {
        // Check permissions for cycling tasks
        if ($task->cycling) {
            $currentUser = User::find(auth()->id());
            $isAdmin = $currentUser->hasRole('Super-Admin') || $currentUser->hasRole('Администратор');

            // Non-admins can only edit their own cycling tasks
            if (!$isAdmin && $task->user_id !== $currentUser->id) {
                return redirect()->route('tasks.cycling')->with('error', 'У вас нет прав на редактирование этой циклической задачи');
            }
        }

        $editData = $this->taskRepository->editData($task);
        return view('tasks.form', $editData);
    }

    public function update(Task $task, TaskRequest $request)
    {
        $wasCycling = $task->cycling;

        // Check permissions for cycling tasks
        if ($wasCycling) {
            $currentUser = User::find(auth()->id());
            $isAdmin = $currentUser->hasRole('Super-Admin') || $currentUser->hasRole('Администратор');

            // Non-admins can only update their own cycling tasks
            if (!$isAdmin && $task->user_id !== $currentUser->id) {
                return redirect()->route('tasks.cycling')->with('error', 'У вас нет прав на редактирование этой циклической задачи');
            }
        }

        // DEBUG: Log initial state
        Log::info('TaskController@update - Before update', [
            'task_id' => $task->id,
            'wasCycling' => $wasCycling,
            'has_schedule' => $task->schedule()->exists(),
            'request_mode' => $request->input('mode'),
        ]);

        $this->taskRepository->update($task, $request);

        // DEBUG: Log after update
        $task->refresh();
        Log::info('TaskController@update - After update', [
            'task_id' => $task->id,
            'cycling_now' => $task->cycling,
            'has_schedule_now' => $task->schedule()->exists(),
        ]);

        try {
            // If it was a cycling task, redirect back to cycling page
            if ($wasCycling) {
                return redirect()->route('tasks.cycling')->with('success', 'Циклическая задача успешно обновлена');
            }
            return redirect()->route('tasks.index')->with('success', 'Задача успешно обновлена');
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        }
    }

    public function destroy($id)
    {
        try {
            $this->taskRepository->destroy($id);
            return redirect()->route('tasks.index')->with('success', 'Задача успешно удалена');
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'Не удалось удалить задачу');
        }
    }

    public function complete(Task $task)
    {
        try {
            $result = $this->taskRepository->complete($task);
            if ($result) {
                return redirect()->route('tasks.index')->with('success', 'Задача успешно завершена');
            }
            return redirect()->back()->with('error', 'Не удалось завершить задачу, У вас нет прав');
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'Не удалось завершить задачу');
        }
    }

    /**
     * Get tasks for Kanban board
     */
    public function getTasks(Request $request)
    {
        $result = $this->taskRepository->getTasks($request);
        return response()->json($result);
    }

    /**
     * Update task status via AJAX
     */
    public function updateStatus(Request $request)
    {
        try {
            $request->validate([
                'task_id' => 'required|exists:tasks,id',
                'status' => 'required|in:created,in_progress,testing,waiting_after_resolution,completed,rejected',
                'completion_status' => 'nullable|in:В срок,Просроч. до 1 дня,Просроч. > 1 дня'
            ]);

            // Check if the user has permission to complete tasks when status is 'completed'
            if ($request->status === 'completed') {
                $currentUser = auth()->user();
                $canComplete = $this->accessSettingService->userHasAccess($currentUser, 'complete_tasks');

                if (!$canComplete) {
                    return response()->json([
                        'success' => false,
                        'message' => 'У вас нет прав для выполнения задач'
                    ], 403);
                }
            }

            $result = $this->taskRepository->updateStatus($request->task_id, $request->status, $request->completion_status);
            return response()->json($result, $result['success'] ? 200 : 422);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка валидации',
                'errors' => $e->errors()
            ], 422);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка при обновлении статуса',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get task details for modal via AJAX
     */
    public function show(Task $task)
    {
        try {
            // Return task with relationships loaded
            $task->load(['responsible', 'responsibles', 'observers', 'departments', 'subtasks', 'user']);

            $currentUser = User::find(auth()->id());
            $isAdmin = $currentUser->hasRole('Super-Admin') || $currentUser->hasRole('Администратор');

            // Determine if user can edit this task
            // User can edit if they created the task OR if they have edit_tasks permission
            $canEdit = ($task->user_id == $currentUser->id) ||
                $this->accessSettingService->userHasAccess($currentUser, 'edit_tasks');

            // Determine if user can complete this task
            // User can complete tasks only if they have complete_tasks permission
            $canComplete = $this->accessSettingService->userHasAccess($currentUser, 'complete_tasks') ?? $isAdmin;

            // Determine if user can delegate this task
            // User can delegate only if they are the current responsible user
            $canDelegate = $task->responsible_id == $currentUser->id;

            // Convert task to array and add permission flags
            $taskData = $task->toArray();

            // Fix date timezone issues by explicitly formatting date fields
            if (isset($taskData['completion_date'])) {
                $taskData['completion_date'] = $task->completion_date ? $task->completion_date->format('Y-m-d H:i:s') : null;
            }
            if (isset($taskData['completed_at'])) {
                $taskData['completed_at'] = $task->completed_at ? $task->completed_at->format('Y-m-d H:i:s') : null;
            }
            if (isset($taskData['finished_at'])) {
                $taskData['finished_at'] = $task->finished_at ? $task->finished_at->format('Y-m-d H:i:s') : null;
            }
            if (isset($taskData['review_date'])) {
                $taskData['review_date'] = $task->review_date ? $task->review_date->format('Y-m-d H:i:s') : null;
            }
            if (isset($taskData['reminded_at'])) {
                $taskData['reminded_at'] = $task->reminded_at ? $task->reminded_at->format('Y-m-d H:i:s') : null;
            }

            if (isset($taskData['rejected_at'])) {
                $taskData['rejected_at'] = $task->rejected_at ? $task->rejected_at->format('Y-m-d H:i:s') : null;
            }

            if (isset($taskData['waiting_after_resolution_at'])) {
                $taskData['waiting_after_resolution_at'] = $task->waiting_after_resolution_at ? $task->waiting_after_resolution_at->format('Y-m-d H:i:s') : null;
            }


            $taskData['can_edit'] = $canEdit;
            $taskData['is_admin'] = $isAdmin;
            $taskData['can_complete'] = $canComplete;
            $taskData['can_delegate'] = $canDelegate;
            return response()->json($taskData);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка при получении данных задачи',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display cycling tasks page
     */
    public function cycling()
    {
        return view('tasks.cycling');
    }

    /**
     * Get cycling tasks for the page
     */
    public function getCyclingTasks(Request $request)
    {
        $currentUser = auth()->user();
        $scope = $request->get('scope', 'my');
        $result = $this->taskRepository->getCyclingTasks($request, $currentUser, $scope);
        return response()->json($result);
    }

    /**
     * Delete a schedule and all its generated tasks
     */
    public function deleteSchedule($scheduleId)
    {
        try {
            $currentUser = auth()->user();
            $result = $this->taskRepository->deleteSchedule($scheduleId, $currentUser);
            if ($result['success']) {
                return redirect()->route('tasks.cycling')->with('success', $result['message']);
            }
            return redirect()->back()->with('error', $result['message']);
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'Не удалось удалить циклическую задачу');
        }
    }

    /**
     * Get files associated with a task
     *
     * @param Task $task
     * @return \Illuminate\Http\JsonResponse
     */
    public function getTaskFiles(Task $task)
    {
        try {
            $files = $task->getMedia('tasks');
            $fileData = [];

            foreach ($files as $file) {
                $fileData[] = [
                    'id' => $file->id,
                    'file_name' => $file->file_name,
                    'mime_type' => $file->mime_type,
                    'size' => $file->size,
                    'url' => $file->getUrl(),
                ];
            }

            return response()->json([
                'success' => true,
                'files' => $fileData
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка при загрузке файлов: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get custom department files associated with a task
     *
     * @param Task $task
     * @return \Illuminate\Http\JsonResponse
     */
    public function getCustomDepartmentFiles(Task $task)
    {
        try {
            $files = $task->getMedia('custom_department_files');
            $fileData = [];

            foreach ($files as $file) {
                $fileData[] = [
                    'id' => $file->id,
                    'file_name' => $file->file_name,
                    'mime_type' => $file->mime_type,
                    'size' => $file->size,
                    'url' => $file->getUrl(),
                ];
            }

            // Get the custom uploader label from the first department that has it enabled
            $label = null;
            $department = $task->departments()
                ->where('custom_uploader_enabled', true)
                ->first();
            
            if ($department) {
                $label = $department->custom_uploader_label ?? 'Дополнительные файлы';
            }

            return response()->json([
                'success' => true,
                'files' => $fileData,
                'label' => $label
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка при загрузке файлов: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get users from the same department as the current responsible user
     */
    public function getDepartmentUsers(Task $task)
    {
        try {
            // $currentUser = auth()->user();

            // // Check if current user is the responsible user
            // if ($task->responsible_id !== $currentUser->id) {
            //     return response()->json([
            //         'success' => false,
            //         'message' => 'Только ответственный может делегировать задачу'
            //     ], 403);
            // }

            $responsible = $task->responsible;
            if (!$responsible) {
                return response()->json([
                    'success' => false,
                    'message' => 'У задачи нет ответственного'
                ], 400);
            }

            // Get users from the same departments as the task
            $taskDepartmentIds = $task->departments->pluck('id');
            $users = User::whereHas('departments', function ($query) use ($taskDepartmentIds) {
                $query->whereIn('department_id', $taskDepartmentIds);
            })->where('id', '!=', $responsible->id)->get(['id', 'name', 'surname', 'position']);

            return response()->json([
                'success' => true,
                'users' => $users
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка при загрузке пользователей: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delegate task to a new responsible user
     */
    public function delegate(Request $request, Task $task)
    {
        try {
            $currentUser = auth()->user();

            // Check if current user is the responsible user
            if ($task->responsible_id !== $currentUser->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Только ответственный может делегировать задачу'
                ], 403);
            }

            $request->validate([
                'new_responsible_id' => 'required|exists:users,id'
            ]);

            $newResponsible = User::find($request->new_responsible_id);
            $currentResponsible = $task->responsible;

            if (!$currentResponsible) {
                return response()->json([
                    'success' => false,
                    'message' => 'У задачи нет текущего ответственного'
                ], 400);
            }

            // Check if new responsible belongs to task's departments
            $taskDepartmentIds = $task->departments->pluck('id');
            $newDepartmentIds = $newResponsible->departments->pluck('id');

            if ($taskDepartmentIds->intersect($newDepartmentIds)->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'User must belong to the same department as the task.'
                ], 400);
            }

            // Update responsible
            $oldResponsible = $currentResponsible;
            $task->responsible_id = $newResponsible->id;
            $task->save();

            event(new TaskDelegated($task, $oldResponsible, $newResponsible));

            // Add current responsible to observers if not already there
            if (!$task->observers()->where('user_id', $currentResponsible->id)->exists()) {
                $task->observers()->attach($currentResponsible->id);
            }

            return response()->json([
                'success' => true,
                'message' => 'Задача успешно делегирована',
                'new_responsible' => $newResponsible->name
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка валидации',
                'errors' => $e->errors()
            ], 422);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка при делегировании задачи: ' . $e->getMessage()
            ], 500);
        }
    }

    public function showCyclingDetail(Task $task)
    {
        $task->load(['schedule.scheduleDates']);
        $scheduledTasks = Task::where('schedule_id', $task->schedule?->id)
            ->where('is_template', false)
            ->with(['comments.user', 'subtasks'])
            ->orderByDesc('scheduled_for')
            ->paginate(15);

        return view('tasks.cycling.detail', compact('task', 'scheduledTasks'));
    }

    public function cyclingTaskSummary(Task $task, Request $request)
    {
        $from = $request->input('from') ? Carbon::parse($request->input('from')) : now()->subMonth();
        $to = $request->input('to') ? Carbon::parse($request->input('to')) : now();

        $scheduleId = $task->schedule?->id;
        if (!$scheduleId) {
            return back()->with('error', 'Задача не является циклической');
        }

        $instances = Task::where('schedule_id', $scheduleId)
            ->where('is_template', false)
            ->whereBetween('scheduled_for', [$from, $to])
            ->with(['comments.user', 'subtasks'])
            ->withCount('comments')
            ->orderByDesc('scheduled_for')
            ->get();

        $total = $instances->count();
        $completed = $instances->where('status', 'completed')->count();
        $percentage = $total > 0 ? round(($completed / $total) * 100) : 0;
        $missedDays = $instances->whereNotIn('status', ['completed', 'testing'])->count();

        $lastComment = null;
        foreach ($instances as $inst) {
            $comment = $inst->comments->sortByDesc('created_at')->first();
            if ($comment) {
                $lastComment = $comment;
                break;
            }
        }

        $mediaCount = 0;
        foreach ($instances as $inst) {
            foreach ($inst->comments as $comment) {
                $mediaCount += $comment->getMedia('comment_attachments')->count();
            }
        }

        return view('tasks.cycling.summary', compact('task', 'instances', 'from', 'to', 'total', 'completed', 'percentage', 'missedDays', 'lastComment', 'mediaCount'));
    }
}

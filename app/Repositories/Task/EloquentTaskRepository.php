<?php

namespace App\Repositories\Task;

use App\Filters\TaskFilter;
use App\Http\Requests\TaskRequest;
use App\Models\Department;
use App\Models\Schedule;
use App\Models\Subtask;
use App\Models\Task;
use App\Models\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class EloquentTaskRepository implements TaskRepository
{
    public function list(Request $request)
    {
        // Process DataTables pagination parameters
        $start = $request->get('start', 0);
        $length = $request->get('length', 1);
        $page = $start / $length + 1;
        $per_page = $length;

        // No need to process search parameter here - it will be handled by the filter

        // Set default values for filters if not provided
        if (!$request->has('cycling')) {
            $request->merge(['cycling' => false]);
        }

        if (!$request->has('reviewed')) {
            $request->merge(['reviewed' => false]);
        }

        // Apply filters and pagination
        $tasks = Task::filter(new TaskFilter($request))
            ->latest()
            ->paginate($per_page, ['*'], 'page', $page);

        $data = [
            'draw' => $request->get('draw'),
            'recordsTotal' => $tasks->total(),
            'recordsFiltered' => $tasks->total(),
            'data' => $this->parse($tasks)
        ];

        return response()->json($data);
    }

    public function find($id)
    {
        return Task::find($id);
    }

    public function store(TaskRequest $request)
    {
        $data = $request->validated();

        // Convert completion_date string to Carbon instance if provided
        if (!empty($data['completion_date'])) {
            $data['completion_date'] = Carbon::createFromFormat('d-m-Y H:i', $data['completion_date'], 'Asia/Omsk');
        }

        // Remove files from $data before creating the Task, as they are not fillable
        $files = $data['files'] ?? [];
        unset($data['files']);

        $departments = $data['departments'] ?? [];
        unset($data['departments']);

        $subtasks = $data['subtasks'] ?? [];
        unset($data['subtasks']);

        $cycle = $data['cycle'] ?? null;
        unset($data['cycle']);

        $task = Task::create($data);

        if (!empty($files)) {
            foreach ($files as $file) {
                $task->addMedia($file)->toMediaCollection('tasks');
            }
        }

        if (!empty($departments)) {
            $task->departments()->attach($departments);
        }
        if (!empty($subtasks)) {

            foreach ($subtasks as $subtask) {
                $task->subtasks()->create($subtask);
            }
        }

        if ($cycle) {
            $schedule = $task->schedule()->create(['cycle' => $cycle]);
        }

        return $task;
    }

    public function createData()
    {
        $currentUser = User::find(auth()->id());
        $isAdmin = $currentUser->hasRole('Super-Admin') || $currentUser->hasRole('Администратор');
        if ($isAdmin) {
            $departments = Department::all();
        } else {
            $departments = $currentUser->departments;
        }
        return [
            'departments' => $departments,
            'users' => User::all(),
            'statuses' => Task::STATUSES,
            'priorities' => Task::PRIORITIES
        ];
    }

    public function update(Task $task, TaskRequest $request)
    {
        $data = $request->validated();
        // Convert completion_date if present
        if (!empty($data['completion_date'])) {
            $data['completion_date'] = Carbon::createFromFormat('d-m-Y H:i', $data['completion_date'], 'Asia/Omsk');
        }
        $task->update($data);


        $files = $data['files'] ?? [];
        unset($data['files']);

        $departments = $data['departments'] ?? [];
        unset($data['departments']);

        $subtasks = $data['subtasks'] ?? [];
        unset($data['subtasks']);

        $cycle = $data['cycle'] ?? null;
        unset($data['cycle']);

        if (!empty($files)) {
            foreach ($files as $file) {
                $task->addMedia($file)->toMediaCollection('tasks');
            }
        }

        if (!empty($departments)) {
            $task->departments()->sync($departments);
        }

        if (!empty($subtasks)) {
            $task->subtasks()->delete();
            foreach ($subtasks as $subtask) {
                if ($subtask['title']) {
                    $task->subtasks()->create($subtask);
                }
            }
        }

        if ($cycle) {
            $schedule = $task->schedule()->updateOrCreate(['task_id' => $task->id], ['cycle' => $cycle]);
        }

        return $task;
    }

    public function destroy($id)
    {
        $task = Task::find($id);
        if ($task) {
            $task->delete();
            return true;
        }
        return false;
    }

    private function parse($tasks)
    {
        $data = [];
        foreach ($tasks as $task) {
            $data[] = [
                $task->title,
                $task->created_at->format('d.m.Y H:i'),
                view('tasks.components.cycle', compact('task'))->render(),
                view('tasks.components.more-button', compact('task'))->render()
            ];
        }
        return $data;
    }

    public function editData(Task $task)
    {
        $currentUser = User::find(auth()->id());
        $isAdmin = $currentUser->hasRole('Super-Admin') || $currentUser->hasRole('Администратор');
        if ($isAdmin) {
            $departments = Department::all();
        } else {
            $departments = $currentUser->departments;
        }
        return [
            'task' => $task,
            'departments' => $departments,
            'users' => User::all(),
            'statuses' => Task::STATUSES,
            'priorities' => Task::PRIORITIES
        ];
    }

    public function complete(Task $task)
    {
        $currentUser = User::find(auth()->id());
        $isAdmin = $currentUser->hasRole('Super-Admin') || $currentUser->hasRole('Администратор');
        if ($task->needs_review && ($task->user_id !== auth()->id()) && !$isAdmin) {
            return false;
        }

        $task->update([
            'reviewer_id' => auth()->id(),
            'review_date' => now(),
            'is_reviewed' => true
        ]);

        return true;
    }

    /**
     * Get tasks for Kanban board or table view
     */
    public function getTasks(Request $request)
    {
        try {
            // Get tasks based on status and apply filters
            $taskFilter = new TaskFilter($request);
            $showCompleted = $request->has('showCompleted') && $request->showCompleted === 'true';

            // Get current user for department filtering
            $currentUser = User::find(auth()->id());

            // Start building the task query
            $query = Task::query()->filter($taskFilter)->whereDoesntHave('schedule');
            $isAdmin = $currentUser->hasRole('Super-Admin') || $currentUser->hasRole('Администратор');

            // Apply department filtering based on user role
            if (!$currentUser->hasRole('Super-Admin') && !$currentUser->hasRole('Администратор')) {
                // For non-admin users, only show tasks from their departments
                $userDepartmentIds = $currentUser->departments->pluck('id')->toArray();
                if (!empty($userDepartmentIds)) {
                    $query->whereHas('departments', function ($q) use ($userDepartmentIds) {
                        $q->whereIn('departments.id', $userDepartmentIds);
                    });
                }
            }
            // For admins, no department filtering (they see all tasks)

            // Get the filtered tasks
            $tasks = $query->latest()->get();

            // Check if user has permission to complete tasks
            $accessSettingService = app(\App\Services\AccessSettingService::class);
            $canComplete = $accessSettingService->userHasAccess($currentUser, 'complete_tasks');


            // Transform tasks to include HTML
            $transformedTasks = $tasks->map(function ($task) use ($showCompleted, $canComplete, $currentUser, $isAdmin) {
                // Check if user can change task status (admins or task responsible/executor)
                $canChangeStatus =
                    $currentUser->hasRole('Super-Admin') ||
                    $currentUser->hasRole('Администратор') ||
                    $currentUser->id === $task->responsible_id ||
                    $currentUser->id === $task->executor_id ||
                    $currentUser->id === $task->user_id;

                $data = [
                    'id' => $task->id,
                    'title' => $task->title,
                    'status' => $task->status,
                    'priority' => $task->priority,
                    'can_complete' => $canComplete,
                    'is_admin' => $isAdmin,
                    'can_change_status' => $canChangeStatus,
                    'html' => View::make('tasks.components.task-card', [
                        'task' => $task,
                        'can_complete' => $canComplete,
                        'is_admin' => $isAdmin,
                        'can_change_status' => $canChangeStatus
                    ])->render()
                ];

                // Add table HTML for completed tasks
                if ($showCompleted && $task->status === 'completed') {
                    $data['table_html'] = View::make('tasks.components.completed-task-row', ['task' => $task])->render();
                }

                return $data;
            });

            return [
                'success' => true,
                'tasks' => $transformedTasks
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Ошибка при загрузке задач',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Update task status via AJAX
     */
    public function updateStatus($taskId, $status)
    {
        try {
            $task = Task::findOrFail($taskId);

            // Get current user for permission checking
            $currentUser = User::find(auth()->id());

            // Check if user has permission to update task status
            $canChangeStatus =
                $currentUser->hasRole('Super-Admin') ||
                $currentUser->hasRole('Администратор') ||
                $currentUser->id === $task->responsible_id ||
                $currentUser->id === $task->executor_id ||
                $currentUser->id === $task->user_id;

            // If user doesn't have permission, return error
            if (!$canChangeStatus) {
                return [
                    'success' => false,
                    'message' => 'У вас нет прав на изменение статуса этой задачи' // 'You don't have permission to change the status of this task'
                ];
            }

            // Check if task is part of a schedule
            if ($task->schedule()->exists()) {
                return [
                    'success' => false,
                    'message' => 'Нельзя изменить статус задачи, связанной с графиком'
                ];
            }

            $previousStatus = $task->status;

            // Update task status
            $task->update([
                'status' => $status
            ]);

            // Clear finished_at only when the previous status was not "testing"
            // and the new status is not "completed" and not "waiting_after_resolution"
            if ($previousStatus !== 'testing' && $status !== 'completed' && $status !== 'waiting_after_resolution') {
                $task->update(['finished_at' => null]);
            }

            // If leaving the 'rejected' status, clear rejected_at
            if ($previousStatus === 'rejected' && $status !== 'completed') {
                $task->update(['rejected_at' => null]);
            }

            // If leaving the 'waiting_after_resolution' status, clear waiting_after_resolution_at
            if ($previousStatus === 'waiting_after_resolution' && $status !== 'completed') {
                $task->update(['waiting_after_resolution_at' => null]);
            }


            // Handle status transitions
            switch ($status) {
                case 'testing':
                    // When moved to testing, mark it as being tested but not yet reviewed

                    $updateData = [
                        'finished_at' => now()
                    ];


                    if (!$task->is_reviewed) {
                        $updateData = array_merge($updateData, [
                            'needs_review' => true
                        ]);
                    }
                    $task->update($updateData);
                    break;

                case 'completed':
                    // When moved to completed, mark as fully reviewed and set completed_at timestamp
                    $updateData = [
                        'completed_at' => now()
                    ];

                    // If coming from a status other than "testing", set finished_at equal to completed_at
                    if ($previousStatus !== 'testing') {
                        $updateData['finished_at'] = $updateData['completed_at'];
                    }

                    if (!$task->is_reviewed) {
                        $updateData = array_merge($updateData, [
                            'reviewer_id' => auth()->id(),
                            'review_date' => now(),
                            'is_reviewed' => true
                        ]);
                    }

                    $task->update($updateData);
                    break;

                case 'rejected':
                    // When moved to rejected, clear completion timestamps and mark as reviewed
                    $updateData = [
                        'completed_at' => null,
                        'finished_at' => null,
                        'rejected_at' => now()
                    ];

                    if (!$task->is_reviewed) {
                        $updateData = array_merge($updateData, [
                            'reviewer_id' => auth()->id(),
                            'review_date' => now(),
                            'is_reviewed' => true
                        ]);
                    }

                    $task->update($updateData);
                    break;

                case 'waiting_after_resolution':
                    // When moved to waiting_after_resolution, only set its timestamp
                    // Do not touch completion/review fields
                    $updateData = [
                        'waiting_after_resolution_at' => now(),
                    ];
                    $task->update($updateData);
                    break;
            }

            return [
                'success' => true,
                'message' => 'Статус задачи обновлен',
                'task' => $task
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Ошибка при обновлении статуса',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Get cycling tasks (original tasks with schedules)
     */
    public function getCyclingTasks(Request $request)
    {
        try {
            // Get tasks that have schedules (original cycling tasks)
            $tasks = Task::query()
                ->whereHas('schedule')
                ->with(['schedule', 'responsible', 'executor'])
                ->latest()
                ->get();

            return [
                'success' => true,
                'tasks' => $tasks
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Ошибка при загрузке циклических задач',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Delete a schedule and all its generated tasks
     */
    public function deleteSchedule($scheduleId)
    {
        try {
            $schedule = Schedule::findOrFail($scheduleId);

            // Delete all tasks generated from this schedule
            $schedule->scheduledTasks()->delete();

            // Delete the schedule itself
            $schedule->delete();

            return [
                'success' => true,
                'message' => 'Циклическая задача и все связанные с ней задачи удалены'
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Ошибка при удалении циклической задачи',
                'error' => $e->getMessage()
            ];
        }
    }
}

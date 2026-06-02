<?php

namespace App\Repositories\Task;

use App\Events\TaskDelegated;
use App\Filters\TaskFilter;
use App\Http\Requests\TaskRequest;
use App\Models\Department;
use App\Models\InternalNotification;
use App\Models\Schedule;
use App\Models\Subdivision;
use App\Models\Task;
use App\Models\User;
use App\Services\FileUploadService;
use App\Services\HtmlStorageUrlNormalizer;
use App\Services\ScheduleConfigValidator;
use App\Traits\SubdivisionAccess;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;

class EloquentTaskRepository implements TaskRepository
{
    use SubdivisionAccess;

    public function list(Request $request)
    {
        // Process DataTables pagination parameters
        $start = $request->get('start', 0);
        $length = $request->get('length', 1);
        $page = $start / $length + 1;
        $per_page = $length;

        // No need to process search parameter here - it will be handled by the filter

        // Set default values for filters if not provided
        if (! $request->has('cycling')) {
            $request->merge(['cycling' => false]);
        }

        if (! $request->has('reviewed')) {
            $request->merge(['reviewed' => false]);
        }

        // Apply filters
        $query = Task::filter(new TaskFilter($request));

        $currentUser = User::find(auth()->id());
        if ($currentUser) {
            $isAdmin = $currentUser->hasRole('Super-Admin') || $currentUser->hasRole('Администратор');
            $globalScope = $currentUser->hasRole('Руководитель компании');
            if (! $isAdmin && ! $globalScope) {
                $userDepartmentIds = $currentUser->departments()->pluck('departments.id')->all();
                if ($userDepartmentIds === []) {
                    $query->whereRaw('0 = 1');
                } else {
                    $query->whereHas('departments', function ($q) use ($userDepartmentIds) {
                        $q->whereIn('departments.id', $userDepartmentIds);
                    });
                }
            }
        }

        // Apply default sorting only if no custom sorting is applied
        if (! $request->has('sort_by') || ! $request->has('sort_direction_new')) {
            $query->latest();
        }

        $tasks = $query->paginate($per_page, ['*'], 'page', $page);

        $data = [
            'draw' => $request->get('draw'),
            'recordsTotal' => $tasks->total(),
            'recordsFiltered' => $tasks->total(),
            'data' => $this->parse($tasks),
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
        if (! empty($data['completion_date'])) {
            $data['completion_date'] = Carbon::createFromFormat('d-m-Y H:i', $data['completion_date'], 'Asia/Omsk');
        }

        // Normalize HTML content for description and subtasks' titles
        $normalizer = app(HtmlStorageUrlNormalizer::class);
        if (! empty($data['description'])) {
            $data['description'] = $normalizer->normalize($data['description']);
        }

        // Handle both old files array and new uploaded_file_ids
        $files = $data['files'] ?? [];
        $uploadedFileIds = $data['uploaded_file_ids'] ?? $data['task_files_ids'] ?? [];
        $customDepartmentFileIds = $data['custom_department_files_ids'] ?? [];

        // Debug logging
        Log::info('EloquentTaskRepository@store - File IDs', [
            'uploaded_file_ids' => $data['uploaded_file_ids'] ?? null,
            'task_files_ids' => $data['task_files_ids'] ?? null,
            'custom_department_files_ids' => $customDepartmentFileIds,
        ]);

        unset($data['files'], $data['uploaded_file_ids'], $data['task_files_ids'], $data['custom_department_files_ids']);

        $departments = $data['departments'] ?? [];
        unset($data['departments']);

        $taskLabels = $data['task_labels'] ?? [];
        unset($data['task_labels']);

        $subtasks = $data['subtasks'] ?? [];
        unset($data['subtasks']);

        $responsibleIds = $data['responsible_ids'] ?? [];
        if (! is_array($responsibleIds)) {
            $responsibleIds = array_filter(explode(',', (string) $responsibleIds));
        }
        $responsibleIds = array_values(array_filter($responsibleIds, fn ($id) => ! empty($id)));
        if (empty($responsibleIds) && ! empty($data['responsible_id'])) {
            $responsibleIds = [(int) $data['responsible_id']];
        }
        if (! empty($responsibleIds)) {
            $data['responsible_id'] = (int) $responsibleIds[0];
        }
        unset($data['responsible_ids']);

        if (! empty($subtasks)) {
            foreach ($subtasks as $i => $subtask) {
                if (isset($subtask['title']) && is_string($subtask['title']) && $subtask['title'] !== '') {
                    $subtasks[$i]['title'] = $normalizer->normalize($subtask['title']);
                }
            }
        }

        // Extract scheduling fields from data and remove from Task mass-assignment
        $scheduleInput = [
            'mode' => $data['mode'] ?? null,
            'cycle' => $data['cycle'] ?? null,
            'every_n_days_time' => $data['every_n_days_time'] ?? null,
            'month_time' => $data['month_time'] ?? null,
            'default_time' => $data['default_time'] ?? null,
            'month_days' => $data['month_days'] ?? null,
            'dates' => $data['dates'] ?? null,
            'days_to_complete' => $data['days_to_complete'] ?? null,
            'week_days' => $data['week_days'] ?? null,
            'single_per_branch' => $data['single_per_branch'] ?? false,
        ];
        // Extract observers from data before creating the task
        $observers = $data['observers'] ?? [];
        unset($data['observers']);

        unset($data['mode'], $data['cycle'], $data['every_n_days_time'], $data['month_time'], $data['default_time'], $data['month_days'], $data['dates'], $data['month_days_text'], $data['days_to_complete'], $data['week_days'], $data['single_per_branch']);

        // VALIDATE SCHEDULE FIRST - before creating any task
        $normalized = app(ScheduleConfigValidator::class)->validateAndNormalize($scheduleInput);

        // Handle "multiple" task_mode — create separate tasks for each responsible
        $taskMode = $data['task_mode'] ?? 'single';
        unset($data['task_mode']);

        if ($taskMode === 'multiple' && count($responsibleIds) > 1) {
            DB::beginTransaction();
            try {
                $firstTask = null;
                foreach ($responsibleIds as $rid) {
                    $taskData = $data;
                    $taskData['responsible_id'] = (int) $rid;
                    $taskData['is_template'] = (bool) $normalized['mode'];
                    $taskData['task_mode'] = 'single';
                    $task = Task::create($taskData);

                    if (! empty($files)) {
                        foreach ($files as $file) {
                            $task->addMedia($file)->preservingOriginal()->toMediaCollection('tasks');
                        }
                    }
                    if (! empty($departments)) {
                        $task->departments()->attach($departments);
                    }
                    if (! empty($taskLabels)) {
                        $task->labels()->attach($taskLabels);
                    }
                    if (! empty($observers)) {
                        $task->observers()->attach($observers);
                    }
                    $task->responsibles()->sync([(int) $rid]);
                    if (! empty($subtasks)) {
                        foreach ($subtasks as $index => $subtask) {
                            $subtask['sort_order'] = $index + 1;
                            $task->subtasks()->create($subtask);
                        }
                    }
                    if ($normalized['mode']) {
                        $schedule = $task->schedule()->create([
                            'mode' => $normalized['mode'],
                            'cycle' => $normalized['cycle'],
                            'month_days' => $normalized['month_days'],
                            'week_days' => $normalized['week_days'] ?: null,
                            'single_per_branch' => $normalized['single_per_branch'] ?? false,
                            'time' => $normalized['time'],
                            'days_to_complete' => $normalized['days_to_complete'],
                        ]);
                        if ($normalized['mode'] === 'on_specific_dates' && ! empty($normalized['dates'])) {
                            $rows = [];
                            foreach ($normalized['dates'] as $d) {
                                $rows[] = ['run_at' => $d['run_at_utc'], 'selected' => $d['selected']];
                            }
                            $schedule->scheduleDates()->createMany($rows);
                        }
                    }
                    if (! $firstTask) {
                        $firstTask = $task;
                    }
                }
                DB::commit();

                return $firstTask;
            } catch (\Throwable $e) {
                DB::rollBack();
                throw $e;
            }
        }

        // Set is_template flag automatically if schedule is provided
        $data['is_template'] = (bool) $normalized['mode'];
        $data['task_mode'] = $taskMode;

        // Start transaction to ensure atomicity
        DB::beginTransaction();

        try {
            $task = Task::create($data);

            // Handle old file uploads (if any)
            if (! empty($files)) {
                foreach ($files as $file) {
                    $task->addMedia($file)->toMediaCollection('tasks');
                }
            }

            // Finalize pending file uploads
            if (! empty($uploadedFileIds)) {
                app(FileUploadService::class)->finalizeFiles($uploadedFileIds, $task, 'tasks');
            }

            // Finalize custom department file uploads
            if (! empty($customDepartmentFileIds)) {
                app(FileUploadService::class)->finalizeFiles($customDepartmentFileIds, $task, 'custom_department_files');
            }

            if (! empty($departments)) {
                $task->departments()->attach($departments);
            }
            if (! empty($taskLabels)) {
                $task->labels()->attach($taskLabels);
            }
            if (! empty($observers)) {
                $task->observers()->attach($observers);
            }

            // Sync responsibles from pivot (for multi-responsible mode)
            if (! empty($responsibleIds)) {
                $task->responsibles()->sync($responsibleIds);
            }
            if (! empty($subtasks)) {
                foreach ($subtasks as $index => $subtask) {
                    $subtask['sort_order'] = $index + 1;
                    $task->subtasks()->create($subtask);
                }
            }

            // Create schedule if provided (validation already done above)
            if ($normalized['mode']) {
                $schedule = $task->schedule()->create([
                    'mode' => $normalized['mode'],
                    'cycle' => $normalized['cycle'],
                    'month_days' => $normalized['month_days'],
                    'week_days' => $normalized['week_days'] ?: null,
                    'single_per_branch' => $normalized['single_per_branch'] ?? false,
                    'time' => $normalized['time'],
                    'days_to_complete' => $normalized['days_to_complete'],
                ]);
                if ($normalized['mode'] === 'on_specific_dates' && ! empty($normalized['dates'])) {
                    $rows = [];
                    foreach ($normalized['dates'] as $d) {
                        $rows[] = [
                            'run_at' => $d['run_at_utc'],
                            'selected' => $d['selected'],
                        ];
                    }
                    $schedule->scheduleDates()->createMany($rows);
                }
            }

            DB::commit();

            return $task;
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function createData()
    {
        $currentUser = User::find(auth()->id());
        $isAdmin = $this->isAdmin();
        $globalScope = $this->hasGlobalTaskAndAnalyticsScope();
        if ($isAdmin || $globalScope) {
            $departments = Department::all();
        } else {
            $departments = $currentUser->departments;
        }

        $users = ($isAdmin || $globalScope)
            ? User::query()->orderBy('name')->get()
            : User::whereIn('id', $this->getCoBoardUserIds())->orderBy('name')->get();

        return [
            'departments' => $departments,
            'users' => $users,
            'subdivisions' => Subdivision::treeOrdered(),
            'statuses' => Task::STATUSES,
            'priorities' => Task::PRIORITIES,
        ];
    }

    public function update(Task $task, TaskRequest $request)
    {
        $data = $request->validated();

        // Convert completion_date if present
        if (! empty($data['completion_date'])) {
            $data['completion_date'] = Carbon::createFromFormat('d-m-Y H:i', $data['completion_date'], 'Asia/Omsk');
        }

        // Normalize HTML content for description and subtasks' titles
        $normalizer = app(HtmlStorageUrlNormalizer::class);
        if (! empty($data['description'])) {
            $data['description'] = $normalizer->normalize($data['description']);
        }

        // Handle both old files array and new uploaded_file_ids
        $files = $data['files'] ?? [];
        $uploadedFileIds = $data['uploaded_file_ids'] ?? $data['task_files_ids'] ?? [];
        $customDepartmentFileIds = $data['custom_department_files_ids'] ?? [];

        // Debug logging
        Log::info('EloquentTaskRepository@update - File IDs', [
            'task_id' => $task->id,
            'uploaded_file_ids' => $data['uploaded_file_ids'] ?? null,
            'task_files_ids' => $data['task_files_ids'] ?? null,
            'custom_department_files_ids' => $customDepartmentFileIds,
        ]);

        unset($data['files'], $data['uploaded_file_ids'], $data['task_files_ids'], $data['custom_department_files_ids']);

        $departments = $data['departments'] ?? [];
        unset($data['departments']);

        $taskLabels = $data['task_labels'] ?? [];
        unset($data['task_labels']);

        $subtasks = $data['subtasks'] ?? [];
        unset($data['subtasks']);

        $responsibleIds = $data['responsible_ids'] ?? [];
        if (! is_array($responsibleIds)) {
            $responsibleIds = array_filter(explode(',', (string) $responsibleIds));
        }
        $responsibleIds = array_values(array_filter($responsibleIds, fn ($id) => ! empty($id)));
        if (empty($responsibleIds) && ! empty($data['responsible_id'])) {
            $responsibleIds = [(int) $data['responsible_id']];
        }
        if (! empty($responsibleIds)) {
            $data['responsible_id'] = (int) $responsibleIds[0];
        }
        unset($data['responsible_ids']);

        if (! empty($subtasks)) {
            foreach ($subtasks as $i => $subtask) {
                if (isset($subtask['title']) && is_string($subtask['title']) && $subtask['title'] !== '') {
                    $subtasks[$i]['title'] = $normalizer->normalize($subtask['title']);
                }
            }
        }

        // Extract scheduling fields and remove from Task mass-assignment
        $scheduleInput = [
            'mode' => $data['mode'] ?? null,
            'cycle' => $data['cycle'] ?? null,
            'every_n_days_time' => $data['every_n_days_time'] ?? null,
            'month_time' => $data['month_time'] ?? null,
            'default_time' => $data['default_time'] ?? null,
            'month_days' => $data['month_days'] ?? null,
            'dates' => $data['dates'] ?? null,
            'days_to_complete' => $data['days_to_complete'] ?? null,
            'week_days' => $data['week_days'] ?? null,
            'single_per_branch' => $data['single_per_branch'] ?? false,
        ];
        // Observers: only sync when the client sent the key (empty multiselect often omits it — do not wipe pivot)
        $observersPresent = array_key_exists('observers', $data);
        $observers = $observersPresent ? ($data['observers'] ?? []) : null;
        unset($data['observers']);

        unset($data['mode'], $data['cycle'], $data['every_n_days_time'], $data['month_time'], $data['default_time'], $data['month_days'], $data['dates'], $data['month_days_text'], $data['days_to_complete'], $data['week_days'], $data['single_per_branch']);

        // Creator (poster) is not changed through this update path
        unset($data['user_id']);

        $normalized = app(ScheduleConfigValidator::class)->validateAndNormalize($scheduleInput);

        $oldResponsibleId = $task->responsible_id;
        $oldResponsibleIds = $task->responsibles()->pluck('users.id')->toArray();

        $taskMode = $data['task_mode'] ?? 'single';

        if ($taskMode === 'multiple' && count($responsibleIds) > 1) {
            unset($data['task_mode']);

            return $this->updateSplitIntoPerResponsibleTasks(
                $task,
                $data,
                $responsibleIds,
                $departments,
                $taskLabels,
                $subtasks,
                $observersPresent,
                $observers,
                $files,
                $uploadedFileIds,
                $customDepartmentFileIds,
                $normalized,
                $oldResponsibleId,
                $oldResponsibleIds
            );
        }

        $data['task_mode'] = $taskMode;

        // Now update the task with cleaned data
        $task->update($data);

        // Handle old file uploads (if any)
        if (! empty($files)) {
            foreach ($files as $file) {
                $task->addMedia($file)->toMediaCollection('tasks');
            }
        }

        // Finalize pending file uploads
        if (! empty($uploadedFileIds)) {
            Log::info('Finalizing regular task files', ['ids' => $uploadedFileIds]);
            app(FileUploadService::class)->finalizeFiles($uploadedFileIds, $task, 'tasks');
        }

        // Finalize custom department file uploads
        if (! empty($customDepartmentFileIds)) {
            Log::info('Finalizing custom department files', ['ids' => $customDepartmentFileIds, 'task_id' => $task->id]);
            app(FileUploadService::class)->finalizeFiles($customDepartmentFileIds, $task, 'custom_department_files');
            Log::info('Custom department files finalized', ['count' => $task->getMedia('custom_department_files')->count()]);
        }

        if (! empty($departments)) {
            $task->departments()->sync($departments);
        }

        $task->labels()->sync($taskLabels);

        if ($observersPresent) {
            $task->observers()->sync($observers ?? []);
        }

        // Sync all assigned responsibles in pivot table
        if (! empty($responsibleIds)) {
            $task->responsibles()->sync($responsibleIds);
        } else {
            $task->responsibles()->detach();
        }

        $this->syncSubtasksForTaskOnUpdate($task, $subtasks);

        $this->syncScheduleOntoTask($task, $normalized);

        // Notify newly assigned responsibles
        $newResponsibleIds = ! empty($responsibleIds) ? array_map('intval', $responsibleIds) : [];
        $addedIds = array_diff($newResponsibleIds, $oldResponsibleIds);

        if ($task->responsible_id != $oldResponsibleId && $task->responsible_id) {
            $addedIds[] = $task->responsible_id;
            $addedIds = array_unique($addedIds);
        }

        if (! empty($addedIds)) {
            $oldResponsible = User::find($oldResponsibleId) ?? $task->user;
            foreach ($addedIds as $newId) {
                $newUser = User::find($newId);
                if ($newUser) {
                    event(new TaskDelegated($task, $oldResponsible, $newUser));
                }
            }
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
                view('tasks.components.more-button', compact('task'))->render(),
            ];
        }

        return $data;
    }

    public function editData(Task $task)
    {
        $currentUser = User::find(auth()->id());
        $isAdmin = $this->isAdmin();
        $globalScope = $this->hasGlobalTaskAndAnalyticsScope();
        if ($isAdmin || $globalScope) {
            $departments = Department::all();
        } else {
            $departments = $currentUser->departments;
        }

        $task->load(['schedule.scheduleDates']);

        Log::info('EloquentTaskRepository@editData', [
            'task_id' => $task->id,
            'cycling' => $task->cycling,
            'has_schedule' => $task->schedule ? true : false,
            'schedule_mode' => $task->schedule?->mode,
            'schedule_dates_count' => $task->schedule?->scheduleDates?->count() ?? 0,
            'schedule_dates' => $task->schedule?->scheduleDates?->toArray() ?? [],
        ]);

        $users = ($isAdmin || $globalScope)
            ? User::all()
            : User::whereIn('id', $this->getCoBoardUserIds())->get();

        return [
            'task' => $task,
            'departments' => $departments,
            'users' => $users,
            'subdivisions' => Subdivision::treeOrdered(),
            'statuses' => Task::STATUSES,
            'priorities' => Task::PRIORITIES,
        ];
    }

    public function complete(Task $task)
    {
        $currentUser = User::find(auth()->id());
        $isAdmin = $currentUser->hasRole('Super-Admin') || $currentUser->hasRole('Администратор');
        $elevated = $isAdmin || $currentUser->hasRole('Руководитель компании');
        if ($task->needs_review && ($task->user_id !== auth()->id()) && ! $elevated) {
            return false;
        }

        $task->update([
            'reviewer_id' => auth()->id(),
            'review_date' => now(),
            'is_reviewed' => true,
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

            $currentUser = User::find(auth()->id());

            $query = Task::query()
                ->with(['user', 'responsible', 'responsibles', 'observers', 'labels'])
                ->filter($taskFilter)
                ->whereDoesntHave('schedule');
            $isAdmin = $this->isAdmin();
            $globalScope = $this->hasGlobalTaskAndAnalyticsScope();

            if (! $isAdmin && ! $globalScope) {
                $userDepartmentIds = $currentUser->departments()->pluck('departments.id')->all();
                if ($userDepartmentIds === []) {
                    $query->whereRaw('0 = 1');
                } else {
                    $query->whereHas('departments', function ($q) use ($userDepartmentIds) {
                        $q->whereIn('departments.id', $userDepartmentIds);
                    });
                }
            }

            // Get the filtered tasks with proper ordering
            if ($showCompleted) {
                // Check if sorting by analytics status is requested
                $sortColumn = $request->get('sort_column') ?: $request->get('sort_by');
                $sortDirection = $request->get('sort_direction') ?: $request->get('sort_direction_new', 'asc');

                if ($sortColumn === 'analytics_status' || $sortColumn === 'completion_status') {
                    // Get all tasks first, then sort by analytics status
                    $tasks = $query->get();

                    // Define analytics status sort order
                    $statusOrder = [
                        'В срок' => 1,
                        'Отклонено' => 2,
                        'Просроч. до 1 дня' => 3,
                        'Просроч. > 1 дня' => 4,
                        'N/A' => 5,
                    ];

                    // Sort tasks by analytics status
                    $tasks = $tasks->sort(function ($a, $b) use ($statusOrder, $sortDirection) {
                        // Calculate analytics status for both tasks
                        $statusA = $this->getAnalyticsStatus($a);
                        $statusB = $this->getAnalyticsStatus($b);

                        $orderA = $statusOrder[$statusA] ?? 999;
                        $orderB = $statusOrder[$statusB] ?? 999;

                        if ($sortDirection === 'desc') {
                            return $orderB <=> $orderA;
                        }

                        return $orderA <=> $orderB;
                    })->values();
                } else {
                    // For completed tasks, order by completed_at DESC to show latest completed first
                    $tasks = $query->orderBy('completed_at', $sortDirection)->get();
                }
            } else {
                // For regular tasks, use default latest() ordering
                $tasks = $query->latest()->get();
            }

            // Check if user has permission to complete tasks
            $accessSettingService = app(\App\Services\AccessSettingService::class);
            $canComplete = $accessSettingService->userHasAccess($currentUser, 'complete_tasks');

            $notificationActions = InternalNotification::where('user_id', $currentUser->id)
                ->whereNull('read_at')
                // "Completed" still sends notifications, but should not show fire indicator on cards.
                ->where('type_code', '!=', 'task_completed')
                ->whereIn('data->task_id', $tasks->pluck('id')->all())
                ->latest()
                ->get()
                ->groupBy(fn ($notification) => (int) ($notification->data['task_id'] ?? 0));

            // Transform tasks to include HTML
            $transformedTasks = $tasks->map(function ($task) use ($showCompleted, $canComplete, $currentUser, $isAdmin, $notificationActions) {
                $canChangeStatus =
                    $currentUser->hasRole('Super-Admin') ||
                    $currentUser->hasRole('Администратор') ||
                    $currentUser->id === $task->responsible_id ||
                    $task->responsibles->contains('id', $currentUser->id) ||
                    $task->observers->contains('id', $currentUser->id) ||
                    $currentUser->id === $task->user_id;

                if (! $canChangeStatus) {
                    $responsibleUser = $task->responsible;
                    if ($responsibleUser && $currentUser->isManagerOf($responsibleUser)) {
                        $canChangeStatus = true;
                    }
                }

                $recentActions = $notificationActions->get($task->id, collect())->take(5)->values();
                $task->setAttribute('unread_actions_count', $recentActions->count());
                $task->setAttribute('recent_actions', $recentActions->map(fn ($notification) => [
                    'id' => $notification->id,
                    'title' => $notification->data['title'] ?? $notification->type_code,
                    'ago' => $notification->created_at->diffForHumans(),
                ])->all());

                $data = [
                    'id' => $task->id,
                    'task_number' => $task->task_number,
                    'display_number' => $task->display_number,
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
                        'can_change_status' => $canChangeStatus,
                    ])->render(),
                ];

                // Add table HTML for completed tasks
                if ($showCompleted && $task->status === 'completed') {
                    $data['table_html'] = View::make('tasks.components.completed-task-row', ['task' => $task])->render();
                }

                return $data;
            });

            return [
                'success' => true,
                'tasks' => $transformedTasks,
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Ошибка при загрузке задач',
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Update task status via AJAX
     */
    public function updateStatus($taskId, $status, $completionStatus = null)
    {
        try {
            $task = Task::findOrFail($taskId);
            $task->loadMissing(['observers', 'responsibles']);

            // Get current user for permission checking
            $currentUser = User::find(auth()->id());

            if (! $this->userHasAccessToTaskBoards($task, $currentUser)) {
                return [
                    'success' => false,
                    'message' => 'Нет доступа к доске этой задачи',
                ];
            }

            // Check if user has permission to update task status
            $canChangeStatus =
                $currentUser->hasRole('Super-Admin') ||
                $currentUser->hasRole('Администратор') ||
                $currentUser->id === $task->responsible_id ||
                $task->responsibles->contains('id', $currentUser->id) ||
                $task->observers->contains('id', $currentUser->id) ||
                $currentUser->id === $task->user_id;

            // Allow managers to change status of tasks assigned to their subordinates
            if (! $canChangeStatus) {
                $responsibleUser = User::withTrashed()->find($task->responsible_id);
                if ($responsibleUser && $currentUser->isManagerOf($responsibleUser)) {
                    $canChangeStatus = true;
                }
            }

            // If user doesn't have permission, return error
            if (! $canChangeStatus) {
                return [
                    'success' => false,
                    'message' => 'У вас нет прав на изменение статуса этой задачи', // 'You don't have permission to change the status of this task'
                ];
            }


            // Check if all subtasks are completed when trying to complete the task
            if ($status === 'completed') {
                $incompleteSubtasks = $task->subtasks()->where('is_completed', false)->count();
                if ($incompleteSubtasks > 0) {
                    return [
                        'success' => false,
                        'message' => 'Завершите все подзадачи',
                    ];
                }
            }

            // Check if all subtasks are completed when trying to move to testing
            if ($status === 'testing') {
                $incompleteSubtasks = $task->subtasks()->where('is_completed', false)->count();
                if ($incompleteSubtasks > 0) {
                    return [
                        'success' => false,
                        'message' => 'Завершите все подзадачи перед отправкой на проверку',
                    ];
                }
            }

            $previousStatus = $task->status;

            // Update task status
            $task->update([
                'status' => $status,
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

            // If leaving the 'completed' status, clear completion_status
            if ($previousStatus === 'completed' && $status !== 'completed') {
                $task->update(['completion_status' => null]);
            }

            // Handle status transitions
            switch ($status) {
                case 'testing':
                    // When moved to testing, mark it as being tested but not yet reviewed

                    $updateData = [
                        'finished_at' => now(),
                    ];

                    if (! $task->is_reviewed) {
                        $updateData = array_merge($updateData, [
                            'needs_review' => true,
                        ]);
                    }
                    $task->update($updateData);
                    break;

                case 'completed':
                    // When moved to completed, mark as fully reviewed and set completed_at timestamp
                    $updateData = [
                        'completed_at' => now(),
                        'closed_by' => $currentUser->id,
                        'closed_at' => now(),
                    ];

                    // If coming from a status other than "testing", set finished_at equal to completed_at
                    if ($previousStatus !== 'testing') {
                        $updateData['finished_at'] = $updateData['completed_at'];
                    }

                    if ($completionStatus) {
                        $updateData['completion_status'] = $completionStatus;
                    } elseif ($task->completion_date) {
                        $completedAt = $updateData['completed_at'];
                        $diffSeconds = $completedAt->diffInSeconds($task->completion_date, false);
                        if ($diffSeconds >= 0) {
                            $updateData['completion_status'] = 'В срок';
                        } elseif ($diffSeconds > -86400) {
                            $updateData['completion_status'] = 'Просроч. до 1 дня';
                        } else {
                            $updateData['completion_status'] = 'Просроч. > 1 дня';
                        }
                    }

                    if (! $task->is_reviewed) {
                        $updateData = array_merge($updateData, [
                            'reviewer_id' => auth()->id(),
                            'review_date' => now(),
                            'is_reviewed' => true,
                        ]);
                    }

                    $task->update($updateData);
                    break;

                case 'rejected':
                    // When moved to rejected, clear completion timestamps and mark as reviewed
                    $updateData = [
                        'completed_at' => null,
                        'finished_at' => null,
                        'rejected_at' => now(),
                    ];

                    if (! $task->is_reviewed) {
                        $updateData = array_merge($updateData, [
                            'reviewer_id' => auth()->id(),
                            'review_date' => now(),
                            'is_reviewed' => true,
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
                'task' => $task,
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Ошибка при обновлении статуса',
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Get cycling tasks (original tasks with schedules)
     */
    public function getCyclingTasks(Request $request, $user, string $scope = 'my')
    {
        try {
            // Check if user has admin role
            $isAdmin = $user->hasRole('Super-Admin') || $user->hasRole('Администратор');
            $isManager = $user->hasRole('Руководитель отдела') || $user->hasRole('Руководитель компании');

            // Get tasks that have schedules (original cycling tasks)
            $query = Task::query()
                ->whereHas('schedule')
                ->with([
                    'schedule',
                    'schedule.scheduleDates' => function ($q) {
                        $q->where('selected', true)->orderBy('run_at');
                    },
                    'responsible',
                    'responsibles:id,name,surname',
                    'responsibleSubdivision:id,name',
                    'observers',
                    'user',
                ]);

            if ($scope === 'all' && ($isAdmin || $user->hasRole('Руководитель компании'))) {
                // Админ и руководитель компании — все циклические задачи
            } elseif ($scope === 'subordinates' && ($isAdmin || $isManager)) {
                $subdivision = $user->subdivision;
                if ($subdivision) {
                    $subordinateUserIds = $subdivision->allUsers()->pluck('id')->toArray();
                    $query->where(function ($q) use ($subordinateUserIds) {
                        $q->whereIn('responsible_id', $subordinateUserIds)
                            ->orWhereIn('user_id', $subordinateUserIds);
                    });
                } else {
                    $query->where('user_id', $user->id);
                }
            } else {
                // Default 'my' scope — own tasks only
                $query->where('user_id', $user->id);
            }

            if ($request->filled('responsible_id')) {
                $rid = (int) $request->input('responsible_id');
                $query->where(function ($q) use ($rid) {
                    $q->where('responsible_id', $rid)
                        ->orWhereHas('responsibles', function ($rq) use ($rid) {
                            $rq->where('users.id', $rid);
                        });
                });
            }

            if ($request->filled('creator_id')) {
                $query->where('user_id', (int) $request->input('creator_id'));
            }

            if ($request->filled('priority')) {
                $query->where('priority', $request->input('priority'));
            }

            if ($request->filled('mode')) {
                $query->whereHas('schedule', function ($q) use ($request) {
                    $q->where('mode', $request->input('mode'));
                });
            }

            if ($request->filled('subdivision_id')) {
                $subdivisionId = (int) $request->input('subdivision_id');
                $query->where(function ($q) use ($subdivisionId) {
                    $q->where('responsible_subdivision_id', $subdivisionId)
                        ->orWhereHas('responsible', fn ($rq) => $rq->where('subdivision_id', $subdivisionId))
                        ->orWhereHas('responsibles', fn ($rq) => $rq->where('subdivision_id', $subdivisionId));
                });
            }

            $tasks = $query->latest()->get();

            if ($request->filled('period')) {
                $period = $request->input('period');
                $tasks = $tasks->filter(function ($task) {
                    return $this->cyclingTaskIsActiveToday($task);
                });
                if ($period === 'inactive_today') {
                    $activeIds = $tasks->pluck('id')->all();
                    $tasks = $query->latest()->get()->reject(fn ($task) => in_array($task->id, $activeIds, true));
                }
            }

            $tz = 'Asia/Omsk';
            foreach ($tasks as $task) {
                $schedule = $task->schedule;
                if ($schedule && $schedule->relationLoaded('scheduleDates')) {
                    $dates = $schedule->getRelation('scheduleDates');
                    $dates->transform(function ($row) use ($tz) {
                        $raw = $row->getRawOriginal('run_at'); // treat as UTC from DB
                        if ($raw) {
                            $row->setAttribute('run_at_omsk', Carbon::parse($raw, 'UTC')->setTimezone($tz)->format('d.m.Y, H:i'));
                        } else {
                            $row->setAttribute('run_at_omsk', null);
                        }

                        return $row;
                    });
                    $schedule->setRelation('scheduleDates', $dates);
                }
            }

            $today = Carbon::today($tz)->toDateString();
            $oneCTasks = $tasks->filter(fn ($t) => $t->schedule && $t->schedule->mode === 'from_1c_schedule');

            if ($oneCTasks->isNotEmpty()) {
                $allRespIds = $oneCTasks->pluck('responsibles')->flatten()->pluck('id')
                    ->merge($oneCTasks->pluck('responsible_id'))
                    ->filter()->unique()->values()->all();

                $workingToday = \App\Models\WorkSchedule::where('date', $today)
                    ->whereIn('user_id', $allRespIds)
                    ->where('shift_type', '!=', 'day_off')
                    ->get()
                    ->groupBy('user_id')
                    ->map(fn ($rows) => $rows->first()->subdivision_id);

                foreach ($oneCTasks as $task) {
                    $respIds = $task->responsibles->pluck('id')->all();
                    if (empty($respIds) && $task->responsible_id) {
                        $respIds = [$task->responsible_id];
                    }
                    $shiftInfo = [];
                    foreach ($respIds as $rid) {
                        $shiftInfo[$rid] = $workingToday->has($rid)
                            ? ['working' => true, 'subdivision_id' => $workingToday[$rid]]
                            : ['working' => false];
                    }
                    $task->setAttribute('shift_today', $shiftInfo);
                }
            }

            return [
                'success' => true,
                'tasks' => $tasks,
                'current_user_id' => $user->id,
                'is_admin' => $isAdmin,
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Ошибка при загрузке циклических задач',
                'error' => $e->getMessage(),
            ];
        }
    }

    private function cyclingTaskIsActiveToday(Task $task): bool
    {
        $schedule = $task->schedule;
        if (! $schedule) {
            return false;
        }

        $today = Carbon::today('Asia/Omsk');

        return match ($schedule->mode) {
            'every_n_days' => $schedule->cycle
                ? $task->created_at->copy()->setTimezone('Asia/Omsk')->startOfDay()->diffInDays($today) % max(1, (int) $schedule->cycle) === 0
                : true,
            'on_month_days' => in_array($today->day, array_map('intval', (array) $schedule->month_days), true),
            'on_specific_dates' => $schedule->scheduleDates
                ->where('selected', true)
                ->contains(fn ($row) => Carbon::parse($row->getRawOriginal('run_at'), 'UTC')->setTimezone('Asia/Omsk')->isSameDay($today)),
            'from_1c_schedule' => $this->cycling1cTaskIsActiveToday($schedule, $today),
            default => false,
        };
    }

    private function cycling1cTaskIsActiveToday(\App\Models\Schedule $schedule, Carbon $today): bool
    {
        $weekDays = $schedule->week_days;
        if (! empty($weekDays)) {
            $weekDays = array_map('intval', (array) $weekDays);
            if (! in_array((int) $today->dayOfWeek, $weekDays, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Delete a schedule and all its generated tasks
     */
    public function deleteSchedule($scheduleId, $user)
    {
        try {
            $schedule = Schedule::findOrFail($scheduleId);

            $isAdmin = $user->hasRole('Super-Admin') || $user->hasRole('Администратор');

            $task = $schedule->task;
            $creator = $task ? User::find($task->user_id) : null;
            $canManage = $isAdmin
                || ($task && $task->user_id === $user->id)
                || ($creator && $user->isManagerOf($creator));

            if (! $canManage) {
                return [
                    'success' => false,
                    'message' => 'У вас нет прав на удаление этой циклической задачи',
                ];
            }

            DB::transaction(function () use ($schedule, $task) {
                // Delete the schedule (cascade removes schedule_dates).
                // Generated tasks keep their schedule_id but no new ones will be created.
                $schedule->delete();

                // Soft-delete the template task so it disappears from all lists.
                if ($task) {
                    $task->delete();
                }
            });

            return [
                'success' => true,
                'message' => 'Циклическая задача удалена из списка; уже созданные задачи оставлены без изменений',
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Ошибка при удалении циклической задачи',
                'error' => $e->getMessage(),
            ];
        }
    }

    private function syncSubtasksForTaskOnUpdate(Task $task, array $subtasks): void
    {
        if (! empty($subtasks)) {
            $submittedIds = [];

            foreach ($subtasks as $index => $subtaskData) {
                if (empty($subtaskData['title'])) {
                    continue;
                }

                if (! empty($subtaskData['id'])) {
                    $existingSubtask = $task->subtasks()->find($subtaskData['id']);

                    if ($existingSubtask) {
                        $existingSubtask->update([
                            'title' => $subtaskData['title'],
                            'sort_order' => $subtaskData['sort_order'] ?? ($index + 1),
                            'requires_media_confirmation' => $subtaskData['requires_media_confirmation'] ?? false,
                        ]);

                        $submittedIds[] = $existingSubtask->id;
                    }
                } else {
                    $newSubtask = $task->subtasks()->create([
                        'title' => $subtaskData['title'],
                        'sort_order' => $subtaskData['sort_order'] ?? ($index + 1),
                        'requires_media_confirmation' => $subtaskData['requires_media_confirmation'] ?? false,
                    ]);

                    $submittedIds[] = $newSubtask->id;
                }
            }

            if (! empty($submittedIds)) {
                $task->subtasks()->whereNotIn('id', $submittedIds)->delete();
            } else {
                $task->subtasks()->delete();
            }
        } else {
            $task->subtasks()->delete();
        }
    }

    private function syncScheduleOntoTask(Task $task, array $normalized): void
    {
        if ($normalized['mode']) {
            $schedule = $task->schedule()->updateOrCreate(
                ['task_id' => $task->id],
                [
                    'mode' => $normalized['mode'],
                    'cycle' => $normalized['cycle'],
                    'month_days' => $normalized['month_days'],
                    'week_days' => $normalized['week_days'] ?: null,
                    'single_per_branch' => $normalized['single_per_branch'] ?? false,
                    'time' => $normalized['time'],
                    'days_to_complete' => $normalized['days_to_complete'],
                ]
            );

            $schedule->scheduleDates()->delete();
            if ($normalized['mode'] === 'on_specific_dates' && ! empty($normalized['dates'])) {
                $rows = [];
                foreach ($normalized['dates'] as $d) {
                    $rows[] = [
                        'run_at' => $d['run_at_utc'],
                        'selected' => $d['selected'],
                    ];
                }
                $schedule->scheduleDates()->createMany($rows);
            }
        } else {
            if ($task->schedule()->exists()) {
                $schedule = $task->schedule;
                $schedule->scheduleDates()->delete();
                $schedule->delete();
                $task->update(['cycling' => false]);
            }
        }
    }

    private function copyTaskMediaCollections(Task $source, Task $target): void
    {
        foreach (['tasks', 'custom_department_files'] as $collection) {
            foreach ($source->getMedia($collection) as $media) {
                $path = $media->getPath();
                if ($path === '' || ! is_readable($path)) {
                    continue;
                }
                $target->addMedia($path)
                    ->usingFileName($media->file_name)
                    ->toMediaCollection($collection);
            }
        }
    }

    /**
     * Turn one shared task into N tasks (one primary responsible each), same as create with task_mode=multiple.
     */
    private function updateSplitIntoPerResponsibleTasks(
        Task $task,
        array $data,
        array $responsibleIds,
        array $departments,
        array $taskLabels,
        array $subtasks,
        bool $observersPresent,
        ?array $observers,
        array $files,
        array $uploadedFileIds,
        array $customDepartmentFileIds,
        array $normalized,
        int $oldResponsibleId,
        array $oldResponsibleIds,
    ): Task {
        $fileUploadService = app(FileUploadService::class);
        $poster = $task->user;

        DB::beginTransaction();
        try {
            $firstRid = (int) $responsibleIds[0];
            $updatePayload = array_merge($data, [
                'responsible_id' => $firstRid,
                'task_mode' => 'single',
                'is_template' => (bool) $normalized['mode'],
            ]);
            $task->update($updatePayload);

            if (! empty($files)) {
                foreach ($files as $file) {
                    $task->addMedia($file)->toMediaCollection('tasks');
                }
            }
            if (! empty($uploadedFileIds)) {
                Log::info('Finalizing regular task files (split)', ['ids' => $uploadedFileIds, 'task_id' => $task->id]);
                $fileUploadService->finalizeFiles($uploadedFileIds, $task, 'tasks');
            }
            if (! empty($customDepartmentFileIds)) {
                Log::info('Finalizing custom department files (split)', ['ids' => $customDepartmentFileIds, 'task_id' => $task->id]);
                $fileUploadService->finalizeFiles($customDepartmentFileIds, $task, 'custom_department_files');
            }

            if (! empty($departments)) {
                $task->departments()->sync($departments);
            }
            $task->labels()->sync($taskLabels);
            if ($observersPresent) {
                $task->observers()->sync($observers ?? []);
            }
            $task->responsibles()->sync([$firstRid]);

            $this->syncSubtasksForTaskOnUpdate($task, $subtasks);
            $this->syncScheduleOntoTask($task, $normalized);

            $newTasks = [];
            foreach (array_slice($responsibleIds, 1) as $rid) {
                $rid = (int) $rid;
                $createPayload = array_merge($data, [
                    'user_id' => $task->user_id,
                    'responsible_id' => $rid,
                    'task_mode' => 'single',
                    'is_template' => (bool) $normalized['mode'],
                ]);
                $newTask = Task::create($createPayload);
                $this->copyTaskMediaCollections($task, $newTask);

                if (! empty($departments)) {
                    $newTask->departments()->sync($departments);
                }
                $newTask->labels()->sync($taskLabels);
                if ($observersPresent) {
                    $newTask->observers()->sync($observers ?? []);
                }
                $newTask->responsibles()->sync([$rid]);

                foreach ($subtasks as $index => $subtaskData) {
                    if (empty($subtaskData['title'])) {
                        continue;
                    }
                    $newTask->subtasks()->create([
                        'title' => $subtaskData['title'],
                        'sort_order' => $subtaskData['sort_order'] ?? ($index + 1),
                        'requires_media_confirmation' => $subtaskData['requires_media_confirmation'] ?? false,
                    ]);
                }

                $this->syncScheduleOntoTask($newTask, $normalized);
                $newTasks[] = $newTask;
            }

            Log::info('Task split into per-responsible tasks', [
                'kept_task_id' => $task->id,
                'new_task_ids' => array_map(fn (Task $t) => $t->id, $newTasks),
            ]);

            $addedIds = array_diff([$firstRid], $oldResponsibleIds);
            if ($firstRid !== $oldResponsibleId && $firstRid) {
                $addedIds[] = $firstRid;
                $addedIds = array_unique($addedIds);
            }
            if (! empty($addedIds)) {
                $oldResponsible = User::find($oldResponsibleId) ?? $poster;
                foreach ($addedIds as $newId) {
                    $newUser = User::find($newId);
                    if ($newUser) {
                        event(new TaskDelegated($task, $oldResponsible, $newUser));
                    }
                }
            }

            if ($poster) {
                foreach ($newTasks as $newTask) {
                    $newUser = User::find($newTask->responsible_id);
                    if ($newUser) {
                        event(new TaskDelegated($newTask, $poster, $newUser));
                    }
                }
            }

            DB::commit();

            return $task->fresh();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Calculate analytics status for a task based on AnalyticsService logic
     */
    private function getAnalyticsStatus(Task $task): string
    {
        if ($task->status === 'rejected' || ($task->status === 'completed' && $task->rejected_at)) {
            return 'Отклонено';
        }

        if ($task->status === 'completed') {
            // Priority 1: Use completion_status if available (user-selected)
            if ($task->completion_status) {
                return $task->completion_status;
            }

            // Priority 2: Fallback to computed status
            if ($task->completion_date && $task->completed_at) {
                $diffSeconds = $task->completed_at->diffInSeconds($task->completion_date, false);
                if ($diffSeconds >= 0) {
                    return 'В срок';
                } elseif ($diffSeconds > -86400) { // less than 1 day overdue
                    return 'Просроч. до 1 дня';
                } else {
                    return 'Просроч. > 1 дня';
                }
            }
        }

        return 'N/A';
    }
}

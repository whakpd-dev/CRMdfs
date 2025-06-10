<?php

namespace App\Http\Controllers;

use App\Http\Requests\TaskRequest;
use App\Models\Department;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use App\Repositories\Task\TaskRepository;
use Exception;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\ValidationException;

class TaskController extends Controller
{
    protected $taskRepository;

    public function __construct(TaskRepository $taskRepository)
    {
        $this->taskRepository  = $taskRepository;
    }

    public function index()
    {
        $departments = Department::all();
        $users = User::all();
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
        $departmentIds = $request->input('department_ids', []);
        
        if (empty($departmentIds)) {
            return response()->json(['users' => []]);
        }
        
        $users = User::whereHas('departments', function($query) use ($departmentIds) {
            $query->whereIn('department_id', $departmentIds);
        })->get(['id', 'name']);
        
        return response()->json(['users' => $users]);
    }
    public function create()
    {
        $createData = $this->taskRepository->createData();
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
        if ($task->schedule()->exists()) {
            return redirect()->route('tasks.index')->with('error', 'Нельзя редактировать задачу, связанную с графиком');
        }
        $editData = $this->taskRepository->editData($task);
        return view('tasks.form', $editData);
    }

    public function update(Task $task, TaskRequest $request)
    {
        if ($task->schedule()->exists()) {
            return redirect()->route('tasks.index')->with('error', 'Нельзя редактировать задачу, связанную с графиком');
        }
        $this->taskRepository->update($task, $request);
        try {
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
                'status' => 'required|in:created,in_progress,testing,completed'
            ]);

            $result = $this->taskRepository->updateStatus($request->task_id, $request->status);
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
            $task->load(['responsible', 'executor', 'departments', 'subtasks']);
            return response()->json($task);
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
        $result = $this->taskRepository->getCyclingTasks($request);
        return response()->json($result);
    }

    /**
     * Delete a schedule and all its generated tasks
     */
    public function deleteSchedule($scheduleId)
    {
        try {
            $result = $this->taskRepository->deleteSchedule($scheduleId);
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
}

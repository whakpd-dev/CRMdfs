<?php

namespace App\Http\Controllers;

use App\Http\Requests\TaskRequest;
use App\Models\Task;
use Illuminate\Http\Request;
use App\Repositories\TaskRepository;
use Exception;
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
        return view('tasks.index');
    }

    public function list(Request $request)
    {
        return $this->taskRepository->list($request);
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
        if ($task->schedule_id) {
            return redirect()->route('tasks.index')->with('error', 'Нельзя редактировать задачу, связанную с графиком');
        }
        $editData = $this->taskRepository->editData($task);
        return view('tasks.form', $editData);
    }

    public function update(Task $task, TaskRequest $request)
    {
        if ($task->schedule_id) {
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
}

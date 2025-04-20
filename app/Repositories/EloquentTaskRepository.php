<?php

namespace App\Repositories;

use App\Http\Requests\TaskRequest;
use App\Models\Department;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class EloquentTaskRepository implements TaskRepository
{
    public function list(Request $request)
    {
        $start = $request->get('start', 0);
        $length = $request->get('length', 1);
        $search = $request->get('search', ['value' => null])['value'];
        $page = $start / $length + 1;
        $per_page = $length;

        $tasks = Task::when($search, function ($query) use ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        })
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

        // Remove files from $data before creating the Task, as they are not fillable
        $files = $data['files'] ?? [];
        unset($data['files']);

        $departments = $data['departments'] ?? [];
        unset($data['departments']);

        $subtasks = $data['subtasks'] ?? [];
        unset($data['subtasks']);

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

        return $task;
    }

    public function createData()
    {
        return [
            'departments' => Department::all(),
            'users' => User::all(),
            'statuses' => Task::STATUSES,
            'priorities' => Task::PRIORITIES
        ];
    }

    public function update(Task $task, TaskRequest $request)
    {
        $data = $request->validated();
        $task->update($data);


        $files = $data['files'] ?? [];
        unset($data['files']);

        $departments = $data['departments'] ?? [];
        unset($data['departments']);

        $subtasks = $data['subtasks'] ?? [];
        unset($data['subtasks']);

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
                view('tasks.components.more-button', compact('task'))->render()
            ];
        }
        return $data;
    }

    public function editData(Task $task)
    {
        return [
            'task' => $task,
            'departments' => Department::all(),
            'users' => User::all(),
            'statuses' => Task::STATUSES,
            'priorities' => Task::PRIORITIES
        ];
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\TaskLabel;
use Illuminate\Http\Request;

class TaskLabelController extends Controller
{
    public function index()
    {
        return view('task-labels.index');
    }

    public function list(Request $request)
    {
        $start = $request->get('start', 0);
        $length = $request->get('length', 10);
        $search = $request->get('search', ['value' => null])['value'];
        $page = $start / $length + 1;

        $labels = TaskLabel::withCount('tasks')
            ->when($search, fn($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->paginate($length, ['*'], 'page', $page);

        return response()->json([
            'draw' => $request->get('draw'),
            'recordsTotal' => $labels->total(),
            'recordsFiltered' => $labels->total(),
            'data' => $labels->map(fn($l) => [
                'id' => $l->id,
                'name' => $l->name,
                'color' => $l->color,
                'tasks_count' => $l->tasks_count,
            ])->values(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'color' => 'required|string|regex:/^#[0-9a-fA-F]{6}$/',
        ], [
            'name.required' => 'Название легенды обязательно.',
            'color.regex' => 'Некорректный формат цвета.',
        ]);

        TaskLabel::create($data);

        return response()->json(['success' => true, 'message' => 'Легенда создана']);
    }

    public function update(Request $request, TaskLabel $taskLabel)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'color' => 'required|string|regex:/^#[0-9a-fA-F]{6}$/',
        ], [
            'name.required' => 'Название легенды обязательно.',
            'color.regex' => 'Некорректный формат цвета.',
        ]);

        $taskLabel->update($data);

        return response()->json(['success' => true, 'message' => 'Легенда обновлена']);
    }

    public function destroy(TaskLabel $taskLabel)
    {
        $taskLabel->tasks()->detach();
        $taskLabel->delete();

        return response()->json(['success' => true, 'message' => 'Легенда удалена']);
    }

    public function jsonList()
    {
        return response()->json(
            TaskLabel::orderBy('name')->get(['id', 'name', 'color'])
        );
    }
}

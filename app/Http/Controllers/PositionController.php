<?php

namespace App\Http\Controllers;

use App\Models\Position;
use Illuminate\Http\Request;

class PositionController extends Controller
{
    public function index()
    {
        return view('positions.index');
    }

    public function list(Request $request)
    {
        $start = $request->get('start', 0);
        $length = $request->get('length', 10);
        $search = $request->get('search', ['value' => null])['value'];
        $page = $start / $length + 1;

        $positions = Position::withCount('users')
            ->when($search, fn($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->paginate($length, ['*'], 'page', $page);

        return response()->json([
            'draw' => $request->get('draw'),
            'recordsTotal' => $positions->total(),
            'recordsFiltered' => $positions->total(),
            'data' => $positions->map(fn($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'users_count' => $p->users_count,
                'created_at' => $p->created_at?->format('d.m.Y'),
            ])->values(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150|unique:positions,name',
        ], [
            'name.required' => 'Название должности обязательно.',
            'name.unique' => 'Такая должность уже существует.',
        ]);

        Position::create($data);

        return response()->json(['success' => true, 'message' => 'Должность создана']);
    }

    public function update(Request $request, Position $position)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150|unique:positions,name,' . $position->id,
        ], [
            'name.required' => 'Название должности обязательно.',
            'name.unique' => 'Такая должность уже существует.',
        ]);

        $oldName = $position->name;
        $position->update($data);

        // Sync the string field on users
        \App\Models\User::where('position', $oldName)->update(['position' => $data['name']]);

        return response()->json(['success' => true, 'message' => 'Должность обновлена']);
    }

    public function destroy(Position $position)
    {
        if ($position->users()->count() > 0) {
            return response()->json(['success' => false, 'message' => 'Нельзя удалить должность, которая назначена пользователям'], 422);
        }

        $position->delete();

        return response()->json(['success' => true, 'message' => 'Должность удалена']);
    }

    public function jsonList()
    {
        return response()->json(
            Position::orderBy('name')->pluck('name')
        );
    }
}

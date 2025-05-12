<?php

namespace App\Http\Controllers;

use App\Models\Subtask;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Exception;

class SubtaskController extends Controller
{
    /**
     * Update the specified subtask's completion status.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Subtask  $subtask
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Subtask $subtask)
    {
        try {
            $request->validate([
                'is_completed' => 'required|boolean',
            ]);

            $subtask->update([
                'is_completed' => $request->is_completed,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Подзадача успешно обновлена',
                'subtask' => $subtask
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка при обновлении подзадачи',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}

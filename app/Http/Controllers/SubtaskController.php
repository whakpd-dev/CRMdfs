<?php

namespace App\Http\Controllers;

use App\Models\Subtask;
use App\Models\Task;
use App\Traits\SubdivisionAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Exception;

class SubtaskController extends Controller
{
    use SubdivisionAccess;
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
            $task = Task::find($subtask->task_id);
            if ($task && ! $this->userCanViewTask($task)) {
                return response()->json(['success' => false, 'message' => 'Нет доступа'], 403);
            }

            $request->validate([
                'is_completed' => 'required|boolean',
            ]);

            // Check if subtask requires media confirmation and user is trying to complete it
            if ($request->is_completed && $subtask->requires_media_confirmation) {
                $currentUser = Auth::user();
                $isCreatorOrAdmin = $currentUser->id === $task->user_id
                    || $currentUser->hasRole('Super-Admin')
                    || $currentUser->hasRole('Администратор');

                if (! $isCreatorOrAdmin) {
                    $hasMediaAttachments = $subtask->comments()
                        ->whereHas('media')
                        ->exists();

                    $hasEmbeddedImages = false;
                    if (!$hasMediaAttachments) {
                        $comments = $subtask->comments()->get();
                        foreach ($comments as $comment) {
                            if (preg_match('/<img[^>]+src=["\']([^"\']+)["\'][^>]*>/i', $comment->content)) {
                                $hasEmbeddedImages = true;
                                break;
                            }
                        }
                    }

                    if (!$hasMediaAttachments && !$hasEmbeddedImages) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Прикрепите медиафайлы'
                        ], 422);
                    }
                }
            }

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

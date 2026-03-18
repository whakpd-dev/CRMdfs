<?php

namespace App\Http\Controllers;

use App\Http\Requests\CommentRequest;
use App\Models\Comment;
use App\Models\PendingFileUpload;
use App\Models\Task;
use App\Models\Subtask;
use App\Repositories\Comment\CommentRepository;
use App\Traits\SubdivisionAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class CommentController extends Controller
{
    use SubdivisionAccess;

    protected $commentRepository;

    public function __construct(CommentRepository $commentRepository)
    {
        $this->commentRepository = $commentRepository;
    }

    /**
     * Store a newly created comment in storage.
     */
    public function store(CommentRequest $request)
    {
        if ($clientId = $request->input('client_id')) {
            $existing = Comment::where('client_id', $clientId)->first();
            if ($existing) {
                $existing->load('user');
                $media = $existing->getMedia('comment_attachments')->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'file_name' => $item->file_name,
                        'mime_type' => $item->mime_type,
                        'size' => $item->size,
                        'url' => $item->getUrl(),
                        'is_image' => str_starts_with($item->mime_type, 'image/')
                    ];
                });
                return response()->json([
                    'success' => true,
                    'comment' => $existing,
                    'media' => $media,
                    'message' => 'Комментарий успешно добавлен'
                ]);
            }
        }

        $comment = $this->commentRepository->store($request);

        // Handle file attachments - support both single and multiple
        $mediaIds = [];
        if ($request->has('media_ids')) {
            $mediaIds = is_array($request->media_ids) ? $request->media_ids : array_filter(explode(',', $request->media_ids));
        } elseif ($request->has('media_id') && $request->media_id) {
            $mediaIds = [$request->media_id];
        }

        foreach ($mediaIds as $pendingId) {
            try {
                $pendingUpload = PendingFileUpload::find($pendingId);
                if ($pendingUpload) {
                    $media = $pendingUpload->getFirstMedia('pending_files');
                    if ($media) {
                        $media->model_type = get_class($comment);
                        $media->model_id = $comment->id;
                        $media->collection_name = 'comment_attachments';
                        $media->disk = 'comment_attachments';
                        $media->save();
                        $this->moveMediaToDisk($media, 'pending_files', 'comment_attachments');
                        $pendingUpload->delete();
                    }
                }
            } catch (\Exception $e) {
                Log::error('Error associating media with comment: ' . $e->getMessage());
            }
        }

        if (empty($mediaIds) && $request->hasFile('attachment')) {
            $comment->addMediaFromRequest('attachment')
                ->toMediaCollection('comment_attachments');
        }

        // Load the comment with its media
        $comment->load('user');
        $media = $comment->getMedia('comment_attachments')->map(function ($item) {
            return [
                'id' => $item->id,
                'file_name' => $item->file_name,
                'mime_type' => $item->mime_type,
                'size' => $item->size,
                'url' => $item->getUrl(),
                'is_image' => str_starts_with($item->mime_type, 'image/')
            ];
        });

        return response()->json([
            'success' => true,
            'comment' => $comment,
            'media' => $media,
            'message' => 'Комментарий успешно добавлен'
        ]);
    }

    /**
     * Get comments for a task.
     */
    public function getTaskComments($taskId)
    {
        if (!$this->canAccessTask($taskId)) {
            return response()->json(['success' => false, 'message' => 'Нет доступа'], 403);
        }

        $comments = $this->commentRepository->getTaskComments($taskId);
        return response()->json([
            'success' => true,
            'comments' => $comments
        ]);
    }

    /**
     * Get comments for a subtask.
     */
    public function getSubtaskComments($subtaskId)
    {
        $subtask = Subtask::find($subtaskId);
        if ($subtask && !$this->canAccessTask($subtask->task_id)) {
            return response()->json(['success' => false, 'message' => 'Нет доступа'], 403);
        }

        $comments = $this->commentRepository->getSubtaskComments($subtaskId);

        return response()->json([
            'success' => true,
            'comments' => $comments
        ]);
    }

    /**
     * Update the specified comment in storage.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'content' => 'required|string'
        ]);

        $comment = $this->commentRepository->update($id, $request->content);

        if ($comment) {
            // Load media for the updated comment
            $media = $comment->getMedia('comment_attachments')->map(function ($item) {
                return [
                    'id' => $item->id,
                    'file_name' => $item->file_name,
                    'mime_type' => $item->mime_type,
                    'size' => $item->size,
                    'url' => $item->getUrl(),
                    'is_image' => str_starts_with($item->mime_type, 'image/')
                ];
            });

            return response()->json([
                'success' => true,
                'comment' => $comment,
                'media' => $media,
                'message' => 'Комментарий успешно обновлен'
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Не удалось обновить комментарий'
        ], 403);
    }

    /**
     * Remove the specified comment from storage.
     */
    public function destroy($id)
    {
        $result = $this->commentRepository->destroy($id);

        if ($result) {
            return response()->json([
                'success' => true,
                'message' => 'Комментарий успешно удален'
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Не удалось удалить комментарий'
        ], 403);
    }

    /**
     * Delete a media attachment from a comment
     */
    public function deleteMedia(Request $request, $commentId, $mediaId)
    {
        try {
            $comment = Comment::findOrFail($commentId);

            // Check if user owns the comment
            if ($comment->user_id !== Auth::id()) {
                return response()->json([
                    'success' => false,
                    'message' => 'У вас нет прав на удаление этого файла'
                ], 403);
            }

            // Find and delete the media
            $media = $comment->getMedia('comment_attachments')->where('id', $mediaId)->first();

            if ($media) {
                $media->delete();

                return response()->json([
                    'success' => true,
                    'message' => 'Файл успешно удален'
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Файл не найден'
            ], 404);
        } catch (\Exception $e) {
            Log::error('Error deleting comment media: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Ошибка при удалении файла'
            ], 500);
        }
    }

    /**
     * Check if current user can access a task based on subdivision visibility.
     */
    private function canAccessTask($taskId): bool
    {
        $visibleUserIds = $this->getVisibleUserIds();
        if ($visibleUserIds === null) {
            return true;
        }

        $task = Task::find($taskId);
        if (!$task) {
            return true;
        }

        $taskUserIds = collect([$task->user_id, $task->responsible_id])->filter()->toArray();
        return !empty(array_intersect($taskUserIds, $visibleUserIds)) || in_array(auth()->id(), $taskUserIds);
    }

    /**
     * Move media file from one disk to another
     */
    protected function moveMediaToDisk($media, string $fromDisk, string $toDisk): bool
    {
        try {
            $fromStorage = \Illuminate\Support\Facades\Storage::disk($fromDisk);
            $toStorage = \Illuminate\Support\Facades\Storage::disk($toDisk);

            $oldPath = $media->id . '/' . $media->file_name;
            $newPath = $media->id . '/' . $media->file_name;

            // Check if source file exists
            if (!$fromStorage->exists($oldPath)) {
                Log::warning('Source file not found for media move', ['media_id' => $media->id, 'path' => $oldPath]);
                return false;
            }

            // Copy file to new disk
            $fileContent = $fromStorage->get($oldPath);
            $toStorage->put($newPath, $fileContent);

            // Delete old file and directory
            $fromStorage->delete($oldPath);
            $fromStorage->deleteDirectory((string) $media->id);

            return true;
        } catch (\Exception $e) {
            Log::error('Failed to move media between disks', [
                'media_id' => $media->id,
                'from_disk' => $fromDisk,
                'to_disk' => $toDisk,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }
}

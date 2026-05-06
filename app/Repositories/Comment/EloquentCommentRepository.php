<?php

namespace App\Repositories\Comment;

use App\Http\Requests\CommentRequest;
use App\Models\Comment;
use App\Models\Task;
use App\Models\Subtask;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Collection;

class EloquentCommentRepository implements CommentRepository
{
    /**
     * Store a new comment for a task or subtask
     */
    public function store(CommentRequest $request)
    {
        $data = $request->validated();
        $data['user_id'] = Auth::id();

        if ($request->commentable_type === 'task') {
            $commentable = Task::findOrFail($request->commentable_id);
        } else {
            $commentable = Subtask::findOrFail($request->commentable_id);
        }

        $commentData = [
            'content' => $data['content'],
            'user_id' => $data['user_id'],
        ];

        if ($request->has('client_id')) {
            $commentData['client_id'] = $request->input('client_id');
        }

        if ($request->filled('parent_id')) {
            $commentData['parent_id'] = $request->input('parent_id');
        }

        return $commentable->comments()->create($commentData);
    }

    /**
     * Get all comments for a specific task
     */
    public function getTaskComments($taskId)
    {
        $task = Task::findOrFail($taskId);
        $comments = $task->comments()->withTrashed()->with([
            'user' => function ($query) {
                $query->withTrashed();
            },
            'parent.user' => function ($query) {
                $query->withTrashed();
            },
        ])->latest()->get();
        return $this->formatCommentsWithMedia($comments);
    }

    /**
     * Get all comments for a specific subtask
     */
    public function getSubtaskComments($subtaskId)
    {
        $subtask = Subtask::findOrFail($subtaskId);
        $comments = $subtask->comments()->withTrashed()->with([
            'user' => function ($query) {
                $query->withTrashed();
            },
            'parent.user' => function ($query) {
                $query->withTrashed();
            },
        ])->latest()->get();
        return $this->formatCommentsWithMedia($comments);
    }

    /**
     * Update a comment
     */
    public function update($id, $content)
    {
        $comment = Comment::findOrFail($id);

        if (!$this->canModifyComment($comment)) {
            return false;
        }

        $comment->update([
            'content' => $content,
            'edited_at' => now()
        ]);

        return $comment->fresh(['user' => function ($query) {
            $query->withTrashed();
        }]);
    }

    /**
     * Delete a comment
     */
    public function destroy($id)
    {
        $comment = Comment::withTrashed()->findOrFail($id);

        // Idempotent delete: if already soft-deleted, treat as success.
        if ($comment->trashed()) {
            return true;
        }

        if (!$this->canModifyComment($comment)) {
            return false;
        }

        return $comment->delete();
    }

    private function canModifyComment(Comment $comment): bool
    {
        if (Auth::id() === $comment->user_id) {
            return true;
        }

        $user = Auth::user();
        return $user && ($user->hasRole('Super-Admin') || $user->hasRole('Администратор') || $user->hasRole('Руководитель отдела'));
    }

    /**
     * Format comments with their media attachments
     */
    public function formatCommentsWithMedia(Collection $comments)
    {
        $currentUser = Auth::user();
        $isPrivileged = $currentUser && ($currentUser->hasRole('Super-Admin') || $currentUser->hasRole('Администратор') || $currentUser->hasRole('Руководитель отдела'));

        return $comments->each(function ($comment) use ($isPrivileged) {
            $media = $comment->getMedia('comment_attachments');
            $formattedMedia = [];

            foreach ($media as $item) {
                $formattedMedia[] = [
                    'id' => $item->id,
                    'file_name' => $item->file_name,
                    'mime_type' => $item->mime_type,
                    'size' => $item->size,
                    'url' => $item->getUrl(),
                    'is_image' => str_starts_with($item->mime_type, 'image/')
                ];
            }

            $comment->mediaItems = $formattedMedia;
            $comment->can_modify = (Auth::id() === $comment->user_id) || $isPrivileged;
            $comment->is_deleted = $comment->trashed();
        });
    }
}

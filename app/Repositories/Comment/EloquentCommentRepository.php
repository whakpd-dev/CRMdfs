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

        return $commentable->comments()->create([
            'content' => $data['content'],
            'user_id' => $data['user_id']
        ]);
    }

    /**
     * Get all comments for a specific task
     */
    public function getTaskComments($taskId)
    {
        $task = Task::findOrFail($taskId);
        $comments = $task->comments()->with(['user' => function ($query) {
            $query->withTrashed();
        }])->latest()->get();
        return $this->formatCommentsWithMedia($comments);
    }

    /**
     * Get all comments for a specific subtask
     */
    public function getSubtaskComments($subtaskId)
    {
        $subtask = Subtask::findOrFail($subtaskId);
        $comments = $subtask->comments()->with(['user' => function ($query) {
            $query->withTrashed();
        }])->latest()->get();
        return $this->formatCommentsWithMedia($comments);
    }

    /**
     * Update a comment
     */
    public function update($id, $content)
    {
        $comment = Comment::findOrFail($id);

        // Check if the user is authorized to edit this comment
        if (Auth::id() !== $comment->user_id) {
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
        $comment = Comment::findOrFail($id);

        // Check if the user is authorized to delete this comment
        if (Auth::id() === $comment->user_id) {
            return $comment->delete();
        }

        return false;
    }

    /**
     * Format comments with their media attachments
     */
    public function formatCommentsWithMedia(Collection $comments)
    {
        return $comments->each(function ($comment) {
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
        });
    }
}

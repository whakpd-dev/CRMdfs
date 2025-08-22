<?php

namespace App\Repositories\Comment;

use App\Http\Requests\CommentRequest;
use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Collection;

interface CommentRepository
{
    public function store(CommentRequest $request);
    public function update($id, $content);
    public function getTaskComments($taskId);
    public function getSubtaskComments($subtaskId);
    public function destroy($id);
    public function formatCommentsWithMedia(Collection $comments);
}

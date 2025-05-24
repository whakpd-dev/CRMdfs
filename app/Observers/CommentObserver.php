<?php

namespace App\Observers;

use App\Models\Comment;
use App\Events\CommentAdded;

class CommentObserver
{
    public function created(Comment $comment): void
    {
        event(new CommentAdded($comment));
    }
}

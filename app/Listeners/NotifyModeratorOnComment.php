<?php

namespace App\Listeners;

use App\Events\CommentSubmitted;
use App\Models\ActivityLog;
use App\Models\Comment;
use Illuminate\Support\Facades\Log;

class NotifyModeratorOnComment
{
    public function handle(CommentSubmitted $event): void
    {
        $comment = $event->comment;
        $message = "Новый комментарий #{$comment->id} от «{$comment->author_name}» поступил на модерацию.";

        Log::info($message, [
            'comment_id' => $comment->id,
            'commentable_type' => $comment->commentable_type,
            'commentable_id' => $comment->commentable_id,
        ]);

        ActivityLog::create([
            'event_name' => 'CommentSubmitted',
            'subject_type' => Comment::class,
            'subject_id' => $comment->id,
            'description' => $message,
        ]);
    }
}

<?php

namespace App\Listeners;

use App\Events\CommentModerated;
use App\Models\ActivityLog;
use App\Models\Comment;
use Illuminate\Support\Facades\Log;

class UpdateArticleAfterCommentModeration
{
    public function handle(CommentModerated $event): void
    {
        $comment = $event->comment;
        $decisionRu = $event->decision === Comment::STATUS_APPROVED ? 'одобрен' : 'отклонён';
        $message = "Комментарий #{$comment->id} от «{$comment->author_name}» {$decisionRu} модератором.";

        if ($event->decision === Comment::STATUS_APPROVED && $comment->commentable) {
            $comment->commentable->touch();
        }

        Log::info($message, [
            'comment_id' => $comment->id,
            'decision' => $event->decision,
        ]);

        ActivityLog::create([
            'event_name' => 'CommentModerated',
            'subject_type' => Comment::class,
            'subject_id' => $comment->id,
            'description' => $message,
        ]);
    }
}

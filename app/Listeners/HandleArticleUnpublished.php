<?php

namespace App\Listeners;

use App\Events\ArticleUnpublished;
use App\Models\ActivityLog;
use App\Models\Article;
use Illuminate\Support\Facades\Log;

class HandleArticleUnpublished
{
    public function handle(ArticleUnpublished $event): void
    {
        $message = "Статья #{$event->article->id} «{$event->article->title}» снята с публикации (переведена в черновик).";

        Log::info($message, [
            'article_id' => $event->article->id,
        ]);

        ActivityLog::create([
            'event_name' => 'ArticleUnpublished',
            'subject_type' => Article::class,
            'subject_id' => $event->article->id,
            'description' => $message,
        ]);
    }
}

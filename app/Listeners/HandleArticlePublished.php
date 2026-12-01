<?php

namespace App\Listeners;

use App\Events\ArticlePublished;
use App\Models\ActivityLog;
use App\Models\Article;
use Illuminate\Support\Facades\Log;

class HandleArticlePublished
{
    public function handle(ArticlePublished $event): void
    {
        $sourceLabel = $event->source === 'scheduler'
            ? 'автоматически по расписанию (CLI)'
            : 'вручную';

        $message = "Статья #{$event->article->id} «{$event->article->title}» опубликована ({$sourceLabel}).";

        Log::info($message, [
            'article_id' => $event->article->id,
            'source' => $event->source,
        ]);

        ActivityLog::create([
            'event_name' => 'ArticlePublished',
            'subject_type' => Article::class,
            'subject_id' => $event->article->id,
            'description' => $message,
        ]);
    }
}

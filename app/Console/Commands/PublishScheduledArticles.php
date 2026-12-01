<?php

namespace App\Console\Commands;

use App\Events\ArticlePublished;
use App\Models\Article;
use Illuminate\Console\Command;

class PublishScheduledArticles extends Command
{
    protected $signature = 'blog:publish-scheduled';

    protected $description = 'Автоматически публикует статьи, у которых наступило запланированное время published_at';

    public function handle(): int
    {
        $dueArticles = Article::scheduledForPublication()->get();

        if ($dueArticles->isEmpty()) {
            $this->info('Нет статей, ожидающих публикации по расписанию.');
            return self::SUCCESS;
        }

        $count = 0;
        foreach ($dueArticles as $article) {
            $article->update([
                'is_published' => true,
            ]);

            ArticlePublished::dispatch($article, 'scheduler');
            $this->line("Опубликована статья #{$article->id}: {$article->title}");
            $count++;
        }

        $this->info("Опубликовано статей по расписанию: {$count}");

        return self::SUCCESS;
    }
}

<?php

namespace Tests\Feature;

use App\Events\ArticlePublished;
use App\Events\ArticleUnpublished;
use App\Events\CommentModerated;
use App\Events\CommentSubmitted;
use App\Models\ActivityLog;
use App\Models\Article;
use App\Models\Category;
use App\Models\Comment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class BlogWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = Category::create([
            'name' => 'Блог',
            'slug' => 'blog',
            'description' => 'Основной раздел блога',
        ]);
    }

    public function test_article_can_be_published_and_unpublished_with_events(): void
    {
        $article = Article::create([
            'category_id' => $this->category->id,
            'title' => 'Черновик статьи',
            'slug' => 'draft-article',
            'author_name' => 'Александр Шеметов',
            'content' => 'Текст черновика.',
            'is_published' => false,
        ]);

        // Публикация
        $res = $this->post(route('articles.publish', $article->id));
        $res->assertRedirect();

        $article->refresh();
        $this->assertTrue($article->is_published);
        $this->assertNotNull($article->published_at);

        $this->assertDatabaseHas('activity_logs', [
            'event_name' => 'ArticlePublished',
            'subject_id' => $article->id,
        ]);

        // Снятие с публикации
        $res = $this->post(route('articles.unpublish', $article->id));
        $res->assertRedirect();

        $article->refresh();
        $this->assertFalse($article->is_published);

        $this->assertDatabaseHas('activity_logs', [
            'event_name' => 'ArticleUnpublished',
            'subject_id' => $article->id,
        ]);
    }

    public function test_scheduled_articles_are_published_by_artisan_command(): void
    {
        $dueArticle = Article::create([
            'category_id' => $this->category->id,
            'title' => 'Отложенная статья (время пришло)',
            'slug' => 'due-scheduled-article',
            'author_name' => 'Александр Шеметов',
            'content' => 'Должна быть опубликована командой.',
            'is_published' => false,
            'published_at' => now()->subMinutes(5),
        ]);

        $futureArticle = Article::create([
            'category_id' => $this->category->id,
            'title' => 'Отложенная статья (будущее)',
            'slug' => 'future-scheduled-article',
            'author_name' => 'Александр Шеметов',
            'content' => 'Не должна публиковаться раньше времени.',
            'is_published' => false,
            'published_at' => now()->addHour(),
        ]);

        $this->artisan('blog:publish-scheduled')
            ->expectsOutputToContain('Опубликовано статей по расписанию: 1')
            ->assertExitCode(0);

        $this->assertTrue($dueArticle->fresh()->is_published);
        $this->assertFalse($futureArticle->fresh()->is_published);

        $log = ActivityLog::where('event_name', 'ArticlePublished')
            ->where('subject_id', $dueArticle->id)
            ->first();

        $this->assertNotNull($log);
        $this->assertStringContainsString('по расписанию', $log->description);
    }

    public function test_comments_require_published_article_and_moderation(): void
    {
        $draft = Article::create([
            'category_id' => $this->category->id,
            'title' => 'Неопубликованная статья',
            'slug' => 'unpublished-article',
            'author_name' => 'Александр Шеметов',
            'content' => 'Нельзя комментировать.',
            'is_published' => false,
        ]);

        $res = $this->post(route('articles.comments.store', $draft->id), [
            'author_name' => 'Читатель',
            'body' => 'Попытка комментария к черновику',
        ]);
        $res->assertRedirect(route('articles.show', $draft->id));
        $this->assertCount(0, $draft->fresh()->comments);

        // Публикуем статью
        $draft->update(['is_published' => true, 'published_at' => now()]);

        $res = $this->post(route('articles.comments.store', $draft->id), [
            'author_name' => 'Читатель',
            'body' => 'Очень полезная статья!',
        ]);
        $res->assertRedirect(route('articles.show', $draft->id));

        $comment = Comment::where('commentable_id', $draft->id)->first();
        $this->assertNotNull($comment);
        $this->assertEquals(Comment::STATUS_PENDING, $comment->status);

        // Пока комментарий на модерации, он не отображается публично
        $showRes = $this->get(route('articles.show', $draft->id));
        $showRes->assertStatus(200);
        $showRes->assertDontSee('Очень полезная статья!');

        // Одобрение модератором
        $modRes = $this->post(route('moderation.comments.approve', $comment->id));
        $modRes->assertRedirect();

        $this->assertEquals(Comment::STATUS_APPROVED, $comment->fresh()->status);
        $this->assertNotNull($comment->fresh()->moderated_at);

        // Теперь комментарий виден на странице статьи
        $showResAfter = $this->get(route('articles.show', $draft->id));
        $showResAfter->assertStatus(200);
        $showResAfter->assertSee('Очень полезная статья!');

        // Проверка событий модерации и отправки комментария в журнале
        $this->assertDatabaseHas('activity_logs', [
            'event_name' => 'CommentSubmitted',
            'subject_id' => $comment->id,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'event_name' => 'CommentModerated',
            'subject_id' => $comment->id,
        ]);
    }

    public function test_comment_rejection_hides_comment_and_moderation_page_loads(): void
    {
        $article = Article::create([
            'category_id' => $this->category->id,
            'title' => 'Публичная статья',
            'slug' => 'public-article',
            'author_name' => 'Александр Шеметов',
            'content' => 'Контент статьи.',
            'is_published' => true,
            'published_at' => now(),
        ]);

        $comment = $article->comments()->create([
            'author_name' => 'Спамер',
            'body' => 'Нежелательный комментарий',
            'status' => Comment::STATUS_PENDING,
        ]);

        $this->get(route('moderation.comments.index'))
            ->assertStatus(200)
            ->assertSee('Нежелательный комментарий');

        $this->post(route('moderation.comments.reject', $comment->id))
            ->assertRedirect();

        $this->assertEquals(Comment::STATUS_REJECTED, $comment->fresh()->status);

        $this->get(route('articles.show', $article->id))
            ->assertStatus(200)
            ->assertDontSee('Нежелательный комментарий');

        $this->get(route('activity.index'))
            ->assertStatus(200)
            ->assertSee('CommentModerated');
    }

    public function test_events_are_dispatched_properly(): void
    {
        Event::fake([
            ArticlePublished::class,
            ArticleUnpublished::class,
            CommentSubmitted::class,
            CommentModerated::class,
        ]);

        $article = Article::create([
            'category_id' => $this->category->id,
            'title' => 'Тест событий',
            'slug' => 'events-test',
            'author_name' => 'Александр Шеметов',
            'content' => 'Проверка диспетчеризации событий.',
            'is_published' => false,
        ]);

        $this->post(route('articles.publish', $article->id));
        Event::assertDispatched(ArticlePublished::class);

        $this->post(route('articles.comments.store', $article->id), [
            'author_name' => 'Иван',
            'body' => 'Проверка события комментария',
        ]);
        Event::assertDispatched(CommentSubmitted::class);

        $comment = Comment::first();
        $this->post(route('moderation.comments.approve', $comment->id));
        Event::assertDispatched(CommentModerated::class);

        $this->post(route('articles.unpublish', $article->id));
        Event::assertDispatched(ArticleUnpublished::class);
    }
}

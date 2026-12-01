<?php

namespace App\Http\Controllers;

use App\Events\ArticlePublished;
use App\Events\ArticleUnpublished;
use App\Events\CommentSubmitted;
use App\Models\Article;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Tag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ArticleController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->query('search');
        $status = $request->query('status', 'all');

        $query = Article::with(['category', 'tags'])->withCount([
            'comments as approved_comments_count' => fn ($q) => $q->approved(),
            'comments',
        ]);

        if ($status === 'published') {
            $query->published();
        } elseif ($status === 'draft') {
            $query->drafts();
        } elseif ($status === 'popular') {
            $query->popular(10);
        } elseif ($status === 'trashed') {
            $query->onlyTrashed();
        }

        if (!empty($search)) {
            $query->search($search);
        }

        $articles = $query->latest()->paginate(10)->withQueryString();
        $categories = Category::orderBy('name')->get();
        $pendingCommentsCount = Comment::pending()->count();

        return view('articles.index', compact('articles', 'categories', 'search', 'status', 'pendingCommentsCount'));
    }

    public function create(): View
    {
        $categories = Category::orderBy('name')->get();
        $tags = Tag::orderBy('name')->get();

        return view('articles.create', compact('categories', 'tags'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'title' => 'required|string|max:255',
            'author_name' => 'required|string|max:100',
            'content' => 'required|string',
            'is_published' => 'nullable|boolean',
            'published_at' => 'nullable|date',
            'tags' => 'nullable|array',
            'tags.*' => 'exists:tags,id',
        ]);

        $baseSlug = Str::slug($validated['title']);
        $slug = $baseSlug ?: 'article';
        $counter = 1;
        while (Article::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        $isPublished = (bool) $request->input('is_published', false);
        $publishedAt = !empty($validated['published_at'])
            ? \Illuminate\Support\Carbon::parse($validated['published_at'])
            : ($isPublished ? now() : null);

        // Если указана дата публикации в будущем и снят флаг немедленной публикации, статья ждёт планировщика
        if ($publishedAt && $publishedAt->isFuture() && !$isPublished) {
            $isPublished = false;
        }

        $article = Article::create([
            'category_id' => $validated['category_id'],
            'title' => $validated['title'],
            'slug' => $slug,
            'author_name' => $validated['author_name'],
            'content' => $validated['content'],
            'is_published' => $isPublished,
            'published_at' => $publishedAt,
            'views_count' => 0,
        ]);

        if (!empty($validated['tags'])) {
            $article->tags()->sync($validated['tags']);
        }

        if ($article->is_published) {
            ArticlePublished::dispatch($article, 'manual');
        }

        return redirect()->route('articles.show', $article)
            ->with('success', $article->is_published
                ? 'Статья успешно создана и опубликована!'
                : ($article->published_at ? 'Статья сохранена и запланирована к автоматической публикации!' : 'Черновик статьи сохранён!'));
    }

    public function show(int $id): View
    {
        $article = Article::withTrashed()
            ->with([
                'category',
                'tags',
                'comments' => fn ($q) => $q->approved()->latest(),
            ])
            ->findOrFail($id);

        if (!$article->trashed()) {
            $article->increment('views_count');
        }

        return view('articles.show', compact('article'));
    }

    public function edit(Article $article): View
    {
        $categories = Category::orderBy('name')->get();
        $tags = Tag::orderBy('name')->get();

        return view('articles.edit', compact('article', 'categories', 'tags'));
    }

    public function update(Request $request, Article $article): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'title' => 'required|string|max:255',
            'author_name' => 'required|string|max:100',
            'content' => 'required|string',
            'is_published' => 'nullable|boolean',
            'published_at' => 'nullable|date',
            'tags' => 'nullable|array',
            'tags.*' => 'exists:tags,id',
        ]);

        $wasPublished = $article->is_published;
        $isPublished = (bool) $request->input('is_published', false);
        $publishedAt = !empty($validated['published_at'])
            ? \Illuminate\Support\Carbon::parse($validated['published_at'])
            : ($isPublished ? ($article->published_at ?? now()) : null);

        $article->update([
            'category_id' => $validated['category_id'],
            'title' => $validated['title'],
            'author_name' => $validated['author_name'],
            'content' => $validated['content'],
            'is_published' => $isPublished,
            'published_at' => $publishedAt,
        ]);

        $article->tags()->sync($validated['tags'] ?? []);

        if (!$wasPublished && $article->is_published) {
            ArticlePublished::dispatch($article, 'manual');
        } elseif ($wasPublished && !$article->is_published) {
            ArticleUnpublished::dispatch($article);
        }

        return redirect()->route('articles.show', $article)
            ->with('success', 'Статья успешно обновлена!');
    }

    public function publish(Article $article): RedirectResponse
    {
        if (!$article->is_published) {
            $article->update([
                'is_published' => true,
                'published_at' => now(),
            ]);

            ArticlePublished::dispatch($article, 'manual');
        }

        return redirect()->back()
            ->with('success', 'Статья опубликована!');
    }

    public function unpublish(Article $article): RedirectResponse
    {
        if ($article->is_published) {
            $article->update([
                'is_published' => false,
            ]);

            ArticleUnpublished::dispatch($article);
        }

        return redirect()->back()
            ->with('success', 'Статья снята с публикации (переведена в черновик)!');
    }

    public function destroy(Article $article): RedirectResponse
    {
        $article->delete();

        return redirect()->route('articles.index')
            ->with('success', 'Статья помещена в архив (мягкое удаление)!');
    }

    public function restore(int $id): RedirectResponse
    {
        $article = Article::onlyTrashed()->findOrFail($id);
        $article->restore();

        return redirect()->route('articles.show', $article)
            ->with('success', 'Статья успешно восстановлена из архива!');
    }

    public function addComment(Request $request, int $id): RedirectResponse
    {
        $article = Article::findOrFail($id);

        if (!$article->is_published) {
            return redirect()->route('articles.show', $article)
                ->with('error', 'Комментирование доступно только для опубликованных статей.');
        }

        $validated = $request->validate([
            'author_name' => 'required|string|max:100',
            'body' => 'required|string|max:1000',
        ]);

        $comment = $article->comments()->create([
            'author_name' => $validated['author_name'],
            'body' => $validated['body'],
            'status' => Comment::STATUS_PENDING,
        ]);

        CommentSubmitted::dispatch($comment);

        return redirect()->route('articles.show', $article)
            ->with('success', 'Комментарий отправлен на модерацию и появится после одобрения!');
    }
}

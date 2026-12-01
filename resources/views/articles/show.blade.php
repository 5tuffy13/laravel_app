@extends('layouts.app')

@section('title', $article->title)

@section('content')
@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

<div class="card" style="max-width: 840px; margin: 0 auto;">
    <div style="margin-bottom: 1.5rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <a href="{{ route('articles.index') }}" style="color: var(--primary); text-decoration: none; font-size: 0.9rem;">← Каталог статей</a>
        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
            @if(!$article->trashed())
                @if($article->is_published)
                    <form action="{{ route('articles.unpublish', $article->id) }}" method="POST">
                        @csrf
                        <button type="submit" style="padding: 0.5rem 1rem; background: #fef3c7; color: #92400e; border: 1px solid #fde68a; border-radius: 6px; cursor: pointer;">Снять с публикации</button>
                    </form>
                @else
                    <form action="{{ route('articles.publish', $article->id) }}" method="POST">
                        @csrf
                        <button type="submit" style="padding: 0.5rem 1rem; background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; border-radius: 6px; cursor: pointer;">Опубликовать</button>
                    </form>
                @endif
                <a href="{{ route('articles.edit', $article->id) }}" class="btn" style="padding: 0.5rem 1rem; background: #64748b; font-size: 0.9rem;">Редактировать</a>
                <form action="{{ route('articles.destroy', $article->id) }}" method="POST" onsubmit="return confirm('Поместить в архив?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" style="padding: 0.5rem 1rem; background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; border-radius: 6px; cursor: pointer;">Удалить (Soft Delete)</button>
                </form>
            @else
                <form action="{{ route('articles.restore', $article->id) }}" method="POST">
                    @csrf
                    <button type="submit" style="padding: 0.5rem 1rem; background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; border-radius: 6px; cursor: pointer;">Восстановить из архива</button>
                </form>
            @endif
        </div>
    </div>

    @if($article->trashed())
        <div class="alert alert-danger">
            ⚠️ Эта статья находится в архиве (Soft Delete: {{ $article->deleted_at->format('d.m.Y H:i') }}).
        </div>
    @endif

    <div style="margin-bottom: 1rem; display: flex; gap: 0.5rem; flex-wrap: wrap;">
        <span style="background: #e0e7ff; color: #3730a3; padding: 0.25rem 0.75rem; border-radius: 4px; font-size: 0.85rem; font-weight: 600;">
            Категория: {{ $article->category->name }}
        </span>
        @if($article->is_published)
            <span style="background: #dcfce7; color: #166534; padding: 0.25rem 0.75rem; border-radius: 4px; font-size: 0.85rem; font-weight: 600;">Опубликовано</span>
        @elseif($article->published_at)
            <span style="background: #e0f2fe; color: #075985; padding: 0.25rem 0.75rem; border-radius: 4px; font-size: 0.85rem; font-weight: 600;">
                Запланировано на {{ $article->published_at->format('d.m.Y H:i') }}
            </span>
        @else
            <span style="background: #fef3c7; color: #92400e; padding: 0.25rem 0.75rem; border-radius: 4px; font-size: 0.85rem;">Черновик</span>
        @endif
    </div>

    <h1 style="font-size: 2rem; margin-bottom: 0.75rem;">{{ $article->title }}</h1>

    <div style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 1.5rem; display: flex; gap: 1rem; flex-wrap: wrap;">
        <span>👤 Автор: <strong>{{ $article->author_name }}</strong></span>
        <span>📅 Создано: {{ $article->created_at->format('d.m.Y H:i') }}</span>
        @if($article->published_at)
            <span>🚀 Публикация: {{ $article->published_at->format('d.m.Y H:i') }}</span>
        @endif
        <span>👁 Просмотров: {{ $article->views_count }}</span>
    </div>

    <div style="line-height: 1.8; font-size: 1.05rem; margin-bottom: 2rem; white-space: pre-line;">
        {{ $article->content }}
    </div>

    <div style="border-top: 1px solid var(--border); padding-top: 1.25rem; margin-bottom: 2rem;">
        <h4 style="font-size: 0.95rem; color: var(--text-muted); margin-bottom: 0.5rem;">Теги:</h4>
        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
            @forelse($article->tags as $tag)
                <span style="background: #f1f5f9; color: #334155; padding: 0.3rem 0.7rem; border-radius: 20px; font-size: 0.85rem;">
                    #{{ $tag->name }}
                </span>
            @empty
                <span style="color: var(--text-muted); font-size: 0.9rem;">Теги не привязаны</span>
            @endforelse
        </div>
    </div>

    <!-- Модерируемые комментарии -->
    <div style="border-top: 1px solid var(--border); padding-top: 1.5rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
            <h3 style="margin-bottom: 0;">Комментарии ({{ $article->comments->count() }})</h3>
            <a href="{{ route('moderation.comments.index') }}" style="font-size: 0.85rem; color: var(--primary); text-decoration: none;">Панель модерации →</a>
        </div>

        <div style="display: grid; gap: 1rem; margin-bottom: 2rem;">
            @forelse($article->comments as $comment)
                <div style="background: #f8fafc; border: 1px solid var(--border); border-radius: 8px; padding: 1rem;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.4rem;">
                        <strong>{{ $comment->author_name }}</strong>
                        <span style="color: var(--text-muted); font-size: 0.8rem;">{{ $comment->created_at->format('d.m.Y H:i') }}</span>
                    </div>
                    <p style="font-size: 0.95rem; color: var(--text);">{{ $comment->body }}</p>
                </div>
            @empty
                <p style="color: var(--text-muted); font-size: 0.95rem;">Одобренных комментариев пока нет.</p>
            @endforelse
        </div>

        @if(!$article->trashed() && $article->is_published)
            <div style="background: #f1f5f9; padding: 1.25rem; border-radius: 8px;">
                <h4 style="margin-bottom: 0.5rem;">Оставить комментарий</h4>
                <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 0.75rem;">
                    Комментарий появится на странице после проверки модератором.
                </p>
                <form action="{{ route('articles.comments.store', $article->id) }}" method="POST">
                    @csrf
                    <div class="form-group">
                        <label for="author_name">Ваше имя <span style="color: var(--error-text);">*</span></label>
                        <input type="text" name="author_name" id="author_name" required placeholder="Имя">
                    </div>
                    <div class="form-group">
                        <label for="body">Комментарий <span style="color: var(--error-text);">*</span></label>
                        <textarea name="body" id="body" rows="3" required placeholder="Ваш отзыв..."></textarea>
                    </div>
                    <button type="submit" class="btn">Отправить на модерацию</button>
                </form>
            </div>
        @elseif(!$article->is_published && !$article->trashed())
            <div class="alert" style="background: #fef3c7; color: #92400e;">
                Комментирование доступно только для опубликованных статей.
            </div>
        @endif
    </div>
</div>
@endsection

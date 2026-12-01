@extends('layouts.app')

@section('title', 'Модерация комментариев')

@section('content')
@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<div class="card">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h1>Модерация комментариев</h1>
            <p style="color: var(--text-muted);">Проверка новых комментариев перед публикацией на страницах блога.</p>
        </div>
        <a href="{{ route('articles.index') }}" class="btn" style="background: #64748b;">← К статьям</a>
    </div>

    <div style="display: flex; gap: 0.5rem; margin-bottom: 1.5rem; flex-wrap: wrap;">
        <a href="{{ route('moderation.comments.index', ['status' => 'pending']) }}" class="btn" style="padding: 0.45rem 0.9rem; font-size: 0.9rem; background: {{ $status === 'pending' ? '#f59e0b' : '#94a3b8' }};">
            На модерации ({{ $counts['pending'] }})
        </a>
        <a href="{{ route('moderation.comments.index', ['status' => 'approved']) }}" class="btn" style="padding: 0.45rem 0.9rem; font-size: 0.9rem; background: {{ $status === 'approved' ? '#16a34a' : '#94a3b8' }};">
            Одобренные ({{ $counts['approved'] }})
        </a>
        <a href="{{ route('moderation.comments.index', ['status' => 'rejected']) }}" class="btn" style="padding: 0.45rem 0.9rem; font-size: 0.9rem; background: {{ $status === 'rejected' ? '#dc2626' : '#94a3b8' }};">
            Отклонённые ({{ $counts['rejected'] }})
        </a>
        <a href="{{ route('moderation.comments.index', ['status' => 'all']) }}" class="btn" style="padding: 0.45rem 0.9rem; font-size: 0.9rem; background: {{ $status === 'all' ? 'var(--primary)' : '#94a3b8' }};">
            Все ({{ $counts['all'] }})
        </a>
    </div>

    @if($comments->isEmpty())
        <p style="color: var(--text-muted); padding: 2rem 0; text-align: center;">В выбранной категории комментариев нет.</p>
    @else
        <div style="display: grid; gap: 1rem;">
            @foreach($comments as $comment)
                <div style="border: 1px solid var(--border); border-radius: 8px; padding: 1.1rem; display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; flex-wrap: wrap;">
                    <div style="flex: 1; min-width: 260px;">
                        <div style="display: flex; gap: 0.6rem; align-items: center; margin-bottom: 0.4rem; flex-wrap: wrap;">
                            <strong>{{ $comment->author_name }}</strong>
                            @if($comment->status === 'pending')
                                <span style="background: #fef3c7; color: #92400e; padding: 0.15rem 0.55rem; border-radius: 4px; font-size: 0.78rem; font-weight: 600;">Ожидает проверки</span>
                            @elseif($comment->status === 'approved')
                                <span style="background: #dcfce7; color: #166534; padding: 0.15rem 0.55rem; border-radius: 4px; font-size: 0.78rem; font-weight: 600;">Одобрен</span>
                            @else
                                <span style="background: #fee2e2; color: #991b1b; padding: 0.15rem 0.55rem; border-radius: 4px; font-size: 0.78rem; font-weight: 600;">Отклонён</span>
                            @endif
                            <span style="color: var(--text-muted); font-size: 0.8rem;">{{ $comment->created_at->format('d.m.Y H:i') }}</span>
                        </div>
                        <p style="margin-bottom: 0.5rem;">{{ $comment->body }}</p>
                        @if($comment->commentable)
                            <span style="font-size: 0.82rem; color: var(--text-muted);">
                                Материал:
                                @if($comment->commentable instanceof \App\Models\Article)
                                    <a href="{{ route('articles.show', $comment->commentable->id) }}" style="color: var(--primary);">{{ $comment->commentable->title }}</a>
                                @else
                                    {{ $comment->commentable->name ?? 'Объект #' . $comment->commentable_id }}
                                @endif
                            </span>
                        @endif
                    </div>

                    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                        @if($comment->status !== 'approved')
                            <form action="{{ route('moderation.comments.approve', $comment->id) }}" method="POST">
                                @csrf
                                <button type="submit" style="padding: 0.45rem 0.85rem; background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; border-radius: 6px; cursor: pointer;">Одобрить</button>
                            </form>
                        @endif
                        @if($comment->status !== 'rejected')
                            <form action="{{ route('moderation.comments.reject', $comment->id) }}" method="POST">
                                @csrf
                                <button type="submit" style="padding: 0.45rem 0.85rem; background: #fef3c7; color: #92400e; border: 1px solid #fde68a; border-radius: 6px; cursor: pointer;">Отклонить</button>
                            </form>
                        @endif
                        <form action="{{ route('moderation.comments.destroy', $comment->id) }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit" style="padding: 0.45rem 0.85rem; background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; border-radius: 6px; cursor: pointer;">Удалить</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>

        <div style="margin-top: 1.5rem;">
            {{ $comments->links() }}
        </div>
    @endif
</div>
@endsection

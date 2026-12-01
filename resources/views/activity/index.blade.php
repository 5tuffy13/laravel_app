@extends('layouts.app')

@section('title', 'Журнал событий блога')

@section('content')
<div class="card">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h1>Журнал событий приложения</h1>
            <p style="color: var(--text-muted);">События публикации контента, автопубликации по расписанию и модерации комментариев (Events & Listeners).</p>
        </div>
        <a href="{{ route('articles.index') }}" class="btn" style="background: #64748b;">← К статьям</a>
    </div>

    @if($logs->isEmpty())
        <p style="color: var(--text-muted); padding: 2rem 0; text-align: center;">Событий пока не зафиксировано.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Время</th>
                    <th>Событие</th>
                    <th>Описание</th>
                </tr>
            </thead>
            <tbody>
                @foreach($logs as $log)
                    <tr>
                        <td style="white-space: nowrap; color: var(--text-muted); font-size: 0.85rem;">{{ $log->created_at->format('d.m.Y H:i:s') }}</td>
                        <td><code style="background: #f1f5f9; padding: 0.2rem 0.5rem; border-radius: 4px;">{{ $log->event_name }}</code></td>
                        <td>{{ $log->description }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div style="margin-top: 1.5rem;">
            {{ $logs->links() }}
        </div>
    @endif
</div>
@endsection

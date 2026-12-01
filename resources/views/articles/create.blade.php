@extends('layouts.app')

@section('title', 'Создать статью')

@section('content')
<div class="card" style="max-width: 720px; margin: 0 auto;">
    <div style="margin-bottom: 1.5rem;">
        <a href="{{ route('articles.index') }}" style="color: var(--primary); text-decoration: none; font-size: 0.9rem;">← Вернуться к каталогу</a>
        <h1 style="margin-top: 0.5rem;">Новая статья</h1>
        <p style="color: var(--text-muted);">Вы можете опубликовать статью сразу или запланировать автоматическую публикацию по времени.</p>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul style="margin-left: 1.25rem;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('articles.store') }}">
        @csrf

        <div class="form-group">
            <label for="category_id">Категория <span style="color: var(--error-text);">*</span></label>
            <select name="category_id" id="category_id" style="width: 100%; padding: 0.75rem; border: 1px solid var(--border); border-radius: 6px; background: #fff;" required>
                <option value="">Выберите категорию...</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" {{ old('category_id') == $category->id ? 'selected' : '' }}>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-group">
            <label for="title">Заголовок статьи <span style="color: var(--error-text);">*</span></label>
            <input type="text" name="title" id="title" value="{{ old('title') }}" required placeholder="Например: Событийная архитектура в Laravel">
        </div>

        <div class="form-group">
            <label for="author_name">Имя автора <span style="color: var(--error-text);">*</span></label>
            <input type="text" name="author_name" id="author_name" value="{{ old('author_name', 'Александр Шеметов') }}" required>
        </div>

        <div class="form-group">
            <label>Теги</label>
            <div style="display: flex; gap: 1rem; flex-wrap: wrap; padding: 0.5rem 0;">
                @foreach($tags as $tag)
                    <label style="display: flex; align-items: center; gap: 0.4rem; font-size: 0.9rem; cursor: pointer;">
                        <input type="checkbox" name="tags[]" value="{{ $tag->id }}" {{ in_array($tag->id, old('tags', [])) ? 'checked' : '' }}>
                        #{{ $tag->name }}
                    </label>
                @endforeach
            </div>
        </div>

        <div class="form-group">
            <label for="content">Текст статьи <span style="color: var(--error-text);">*</span></label>
            <textarea name="content" id="content" rows="6" required placeholder="Введите содержание статьи...">{{ old('content') }}</textarea>
        </div>

        <div class="form-group">
            <label for="published_at">Запланировать время публикации (необязательно)</label>
            <input type="datetime-local" name="published_at" id="published_at" value="{{ old('published_at') }}" style="padding: 0.65rem; border: 1px solid var(--border); border-radius: 6px;">
            <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.25rem;">
                Для отложенной публикации снимите галочку ниже и укажите дату/время — команда <code>php artisan blog:publish-scheduled</code> опубликует статью автоматически.
            </p>
        </div>

        <div class="form-group">
            <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                <input type="checkbox" name="is_published" value="1" {{ old('is_published', '1') ? 'checked' : '' }}>
                <span>Опубликовать сразу</span>
            </label>
        </div>

        <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
            <button type="submit" class="btn">Сохранить статью</button>
            <a href="{{ route('articles.index') }}" class="btn" style="background: #64748b;">Отмена</a>
        </div>
    </form>
</div>
@endsection

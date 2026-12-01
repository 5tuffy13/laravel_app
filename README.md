# Laravel Blog Application (v3.0 — Приложение «Блог»)

Веб-приложение «Блог» на фреймворке Laravel 11 с управлением публикациями, отложенной автоматической публикацией через консольные команды, модерацией комментариев и событийной архитектурой.

## Реализованная функциональность (этап v3.0)

### 1. Управление публикацией контента
- Создание, редактирование, мягкое удаление (`SoftDeletes`) и восстановление статей.
- Явная публикация (`POST /articles/{article}/publish`) и снятие с публикации (`POST /articles/{article}/unpublish`) из каталога и страницы статьи.
- Фильтрация по статусам: опубликованные, черновики/запланированные, популярные, архив.

### 2. Автоматическая публикация по расписанию (CLI + Scheduler)
- Поле `published_at` в таблице `articles` для задания даты/времени отложенной публикации.
- Консольная команда `App\Console\Commands\PublishScheduledArticles`:
  ```bash
  php artisan blog:publish-scheduled
  ```
- Регистрация в планировщике `routes/console.php`:
  ```php
  Schedule::command('blog:publish-scheduled')->everyMinute();
  ```

### 3. Модерируемое комментирование опубликованного контента
- Комментировать можно только опубликованные и не удалённые статьи.
- Новые комментарии создаются со статусом `pending` и скрыты от читателей до проверки модератором.
- Панель модерации `GET /moderation/comments` (`CommentModerationController`): фильтры по статусам (`pending`, `approved`, `rejected`, `all`), одобрение (`approve`), отклонение (`reject`) и удаление.

### 4. События и слушатели (Events & Listeners)
Логика уведомлений и аудита вынесена в события и слушатели:
- `ArticlePublished` → `HandleArticlePublished` (запись в лог и `activity_logs`, включая источник `manual` или `scheduler`)
- `ArticleUnpublished` → `HandleArticleUnpublished`
- `CommentSubmitted` → `NotifyModeratorOnComment`
- `CommentModerated` → `UpdateArticleAfterCommentModeration`
- Страница журнала событий в интерфейсе: `GET /activity`.

## Запуск и проверка

```bash
composer install
php artisan migrate --seed
php artisan test
php artisan blog:publish-scheduled
php artisan schedule:list
php artisan event:list
```

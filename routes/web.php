<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\CommentModerationController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/form', [FeedbackController::class, 'create'])->name('form.show');
Route::post('/form', [FeedbackController::class, 'store'])->name('form.store');
Route::get('/records', [FeedbackController::class, 'index'])->name('records.index');

// CRUD для статей, публикация/снятие с публикации, комментарии
Route::resource('articles', ArticleController::class);
Route::post('articles/{id}/restore', [ArticleController::class, 'restore'])->name('articles.restore');
Route::post('articles/{article}/publish', [ArticleController::class, 'publish'])->name('articles.publish');
Route::post('articles/{article}/unpublish', [ArticleController::class, 'unpublish'])->name('articles.unpublish');
Route::post('articles/{id}/comments', [ArticleController::class, 'addComment'])->name('articles.comments.store');

// Модерация комментариев
Route::get('moderation/comments', [CommentModerationController::class, 'index'])->name('moderation.comments.index');
Route::post('moderation/comments/{comment}/approve', [CommentModerationController::class, 'approve'])->name('moderation.comments.approve');
Route::post('moderation/comments/{comment}/reject', [CommentModerationController::class, 'reject'])->name('moderation.comments.reject');
Route::delete('moderation/comments/{comment}', [CommentModerationController::class, 'destroy'])->name('moderation.comments.destroy');

// Журнал событий блога
Route::get('activity', [ActivityLogController::class, 'index'])->name('activity.index');

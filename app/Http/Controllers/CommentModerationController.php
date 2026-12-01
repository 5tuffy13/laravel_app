<?php

namespace App\Http\Controllers;

use App\Events\CommentModerated;
use App\Models\Comment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CommentModerationController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', Comment::STATUS_PENDING);

        $query = Comment::with('commentable')->latest();

        if (in_array($status, [Comment::STATUS_PENDING, Comment::STATUS_APPROVED, Comment::STATUS_REJECTED], true)) {
            $query->where('status', $status);
        }

        $comments = $query->paginate(15)->withQueryString();

        $counts = [
            'pending' => Comment::pending()->count(),
            'approved' => Comment::approved()->count(),
            'rejected' => Comment::rejected()->count(),
            'all' => Comment::count(),
        ];

        return view('moderation.comments', compact('comments', 'status', 'counts'));
    }

    public function approve(Comment $comment): RedirectResponse
    {
        $comment->update([
            'status' => Comment::STATUS_APPROVED,
            'moderated_at' => now(),
        ]);

        CommentModerated::dispatch($comment, Comment::STATUS_APPROVED);

        return redirect()->back()
            ->with('success', 'Комментарий одобрен и опубликован на странице материала!');
    }

    public function reject(Comment $comment): RedirectResponse
    {
        $comment->update([
            'status' => Comment::STATUS_REJECTED,
            'moderated_at' => now(),
        ]);

        CommentModerated::dispatch($comment, Comment::STATUS_REJECTED);

        return redirect()->back()
            ->with('success', 'Комментарий отклонён модератором.');
    }

    public function destroy(Comment $comment): RedirectResponse
    {
        $comment->delete();

        return redirect()->back()
            ->with('success', 'Комментарий удалён.');
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Comment\StoreCommentRequest;
use App\Http\Requests\Comment\UpdateCommentRequest;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Services\CommentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CommentController extends Controller
{
    public function __construct(private readonly CommentService $comments) {}

    public function index(Request $request): View
    {
        $postId = $request->filled('post_id') ? (int) $request->query('post_id') : null;
        $items = $this->comments->paginated($postId);

        return view('comments.index', compact('items'));
    }

    public function create(): View
    {
        $this->authorize('create', Comment::class);

        $posts = Post::query()->orderByDesc('id')->get(['id', 'title']);

        return view('comments.create', compact('posts'));
    }

    public function store(StoreCommentRequest $request): RedirectResponse
    {
        $this->authorize('create', Comment::class);
        $this->comments->createComment($request->validated(), $this->author($request));

        return redirect()
            ->route('comments.index')
            ->with('success', 'Коментар успішно створено!');
    }

    public function show(Comment $comment): View
    {
        return view('comments.show', ['item' => $this->comments->loadForShow($comment)]);
    }

    public function edit(Comment $comment): View
    {
        $this->authorize('update', $comment);

        $posts = Post::query()->orderByDesc('id')->get(['id', 'title']);

        return view('comments.edit', compact('comment', 'posts'));
    }

    public function update(UpdateCommentRequest $request, Comment $comment): RedirectResponse
    {
        $this->authorize('update', $comment);
        $this->comments->updateComment($comment, $request->validated());

        return redirect()
            ->route('comments.index')
            ->with('success', 'Коментар успішно оновлено!');
    }

    public function destroy(Comment $comment): RedirectResponse
    {
        $this->authorize('delete', $comment);
        $this->comments->deleteComment($comment);

        return redirect()
            ->route('comments.index')
            ->with('success', 'Коментар успішно видалено!');
    }

    private function author(Request $request): User
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(401);
        }

        return $user;
    }
}

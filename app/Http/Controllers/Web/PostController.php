<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Post\StorePostRequest;
use App\Http\Requests\Post\UpdatePostRequest;
use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Services\PostService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PostController extends Controller
{
    public function __construct(private readonly PostService $posts) {}

    public function index(): View
    {
        $items = $this->posts->paginated();

        return view('posts.index', compact('items'));
    }

    public function create(): View
    {
        $this->authorize('create', Post::class);

        $categories = Category::query()->orderBy('name')->get();
        $tags = Tag::query()->orderBy('name')->get();

        return view('posts.create', compact('categories', 'tags'));
    }

    public function store(StorePostRequest $request): RedirectResponse
    {
        $this->authorize('create', Post::class);
        $this->posts->createPost($request->validated(), $this->author($request));

        return redirect()
            ->route('posts.index')
            ->with('success', 'Допис успішно створено!');
    }

    public function show(Post $post): View
    {
        return view('posts.show', ['item' => $this->posts->loadForShow($post)]);
    }

    public function edit(Post $post): View
    {
        $this->authorize('update', $post);

        $categories = Category::query()->orderBy('name')->get();
        $tags = Tag::query()->orderBy('name')->get();
        $post->load('tags');

        return view('posts.edit', compact('post', 'categories', 'tags'));
    }

    public function update(UpdatePostRequest $request, Post $post): RedirectResponse
    {
        $this->authorize('update', $post);
        $this->posts->updatePost($post, $request->validated());

        return redirect()
            ->route('posts.index')
            ->with('success', 'Допис успішно оновлено!');
    }

    public function destroy(Post $post): RedirectResponse
    {
        $this->authorize('delete', $post);
        $this->posts->deletePost($post);

        return redirect()
            ->route('posts.index')
            ->with('success', 'Допис успішно видалено!');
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

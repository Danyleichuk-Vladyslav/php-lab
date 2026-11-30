<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tag\StoreTagRequest;
use App\Http\Requests\Tag\UpdateTagRequest;
use App\Models\Tag;
use App\Services\TagService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TagController extends Controller
{
    public function __construct(private readonly TagService $tags) {}

    public function index(): View
    {
        $items = $this->tags->paginated();

        return view('tags.index', compact('items'));
    }

    public function create(): View
    {
        $this->authorize('create', Tag::class);

        return view('tags.create');
    }

    public function store(StoreTagRequest $request): RedirectResponse
    {
        $this->authorize('create', Tag::class);
        $this->tags->createTag($request->validated());

        return redirect()
            ->route('tags.index')
            ->with('success', 'Тег успішно створено!');
    }

    public function show(Tag $tag): View
    {
        return view('tags.show', ['item' => $this->tags->loadForShow($tag)]);
    }

    public function edit(Tag $tag): View
    {
        $this->authorize('update', $tag);

        return view('tags.edit', compact('tag'));
    }

    public function update(UpdateTagRequest $request, Tag $tag): RedirectResponse
    {
        $this->authorize('update', $tag);
        $this->tags->updateTag($tag, $request->validated());

        return redirect()
            ->route('tags.index')
            ->with('success', 'Тег успішно оновлено!');
    }

    public function destroy(Tag $tag): RedirectResponse
    {
        $this->authorize('delete', $tag);
        $this->tags->deleteTag($tag);

        return redirect()
            ->route('tags.index')
            ->with('success', 'Тег успішно видалено!');
    }
}

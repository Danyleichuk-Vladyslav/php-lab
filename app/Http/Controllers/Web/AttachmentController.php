<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Attachment\StoreAttachmentRequest;
use App\Http\Requests\Attachment\UpdateAttachmentRequest;
use App\Models\Attachment;
use App\Models\Post;
use App\Services\AttachmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttachmentController extends Controller
{
    public function __construct(private readonly AttachmentService $attachments) {}

    public function index(Request $request): View
    {
        $postId = $request->filled('post_id') ? (int) $request->query('post_id') : null;
        $items = $this->attachments->paginated($postId);

        return view('attachments.index', compact('items'));
    }

    public function create(): View
    {
        $this->authorize('create', Attachment::class);

        $posts = Post::query()
            ->where('user_id', auth()->id())
            ->orderByDesc('id')
            ->get(['id', 'title']);

        return view('attachments.create', compact('posts'));
    }

    public function store(StoreAttachmentRequest $request): RedirectResponse
    {
        $this->authorize('create', Attachment::class);
        $post = Post::query()->findOrFail($request->validated('post_id'));
        $this->authorize('update', $post);
        $this->attachments->createAttachment($request->validated());

        return redirect()
            ->route('attachments.index')
            ->with('success', 'Вкладення успішно створено!');
    }

    public function show(Attachment $attachment): View
    {
        return view('attachments.show', ['item' => $this->attachments->loadForShow($attachment)]);
    }

    public function edit(Attachment $attachment): View
    {
        $this->authorize('update', $attachment);

        $posts = Post::query()
            ->where('user_id', auth()->id())
            ->orderByDesc('id')
            ->get(['id', 'title']);

        return view('attachments.edit', compact('attachment', 'posts'));
    }

    public function update(UpdateAttachmentRequest $request, Attachment $attachment): RedirectResponse
    {
        $this->authorize('update', $attachment);
        $post = Post::query()->findOrFail($request->validated('post_id'));
        $this->authorize('update', $post);
        $this->attachments->updateAttachment($attachment, $request->validated());

        return redirect()
            ->route('attachments.index')
            ->with('success', 'Вкладення успішно оновлено!');
    }

    public function destroy(Attachment $attachment): RedirectResponse
    {
        $this->authorize('delete', $attachment);
        $this->attachments->deleteAttachment($attachment);

        return redirect()
            ->route('attachments.index')
            ->with('success', 'Вкладення успішно видалено!');
    }
}

<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Comment;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class CommentService
{
    public function paginated(?int $postId = null, int $perPage = 10): LengthAwarePaginator
    {
        $query = Comment::query()->with(['post', 'user'])->latest();

        if ($postId) {
            $query->where('post_id', $postId);
        }

        return $query->paginate($perPage)->withQueryString();
    }

    public function loadForShow(Comment $comment): Comment
    {
        return $comment->load(['post', 'user']);
    }

    public function createComment(array $data, User $author): Comment
    {
        return DB::transaction(function () use ($data, $author): Comment {
            $comment = Comment::create([
                'post_id' => $data['post_id'],
                'user_id' => $author->id,
                'author_name' => $author->name,
                'body' => $data['body'],
                'status' => $data['status'] ?? 'visible',
            ]);

            return $comment->load(['post', 'user']);
        });
    }

    public function updateComment(Comment $comment, array $data): Comment
    {
        return DB::transaction(function () use ($comment, $data): Comment {
            $comment->update([
                'post_id' => $data['post_id'],
                'body' => $data['body'],
                'status' => $data['status'] ?? $comment->status,
            ]);

            return $comment->load(['post', 'user']);
        });
    }

    public function deleteComment(Comment $comment): void
    {
        DB::transaction(function () use ($comment): void {
            $comment->delete();
        });
    }
}

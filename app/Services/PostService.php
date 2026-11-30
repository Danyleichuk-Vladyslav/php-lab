<?php

declare(strict_types=1);

namespace App\Services;

use App\Jobs\SendPostCreatedNotificationJob;
use App\Models\Post;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PostService
{
    public function paginated(int $perPage = 10): LengthAwarePaginator
    {
        return Post::query()
            ->with(['category', 'tags', 'user'])
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function loadForShow(Post $post): Post
    {
        return $post->load(['category', 'tags', 'user', 'comments.user', 'attachments']);
    }

    public function createPost(array $data, User $author): Post
    {
        $post = DB::transaction(function () use ($data, $author): Post {
            $post = Post::create([
                'user_id' => $author->id,
                'category_id' => $data['category_id'],
                'title' => $data['title'],
                'body' => $data['body'],
                'status' => $data['status'] ?? 'published',
                'published_at' => $data['published_at'] ?? now(),
                'views_count' => 0,
            ]);

            $post->tags()->sync($data['tags'] ?? []);

            return $post->load(['category', 'tags', 'user']);
        });

        SendPostCreatedNotificationJob::dispatch($post);

        return $post;
    }

    public function updatePost(Post $post, array $data): Post
    {
        return DB::transaction(function () use ($post, $data): Post {
            $post->update([
                'category_id' => $data['category_id'],
                'title' => $data['title'],
                'body' => $data['body'],
                'status' => $data['status'] ?? $post->status,
                'published_at' => $data['published_at'] ?? $post->published_at,
            ]);

            $post->tags()->sync($data['tags'] ?? []);

            return $post->load(['category', 'tags', 'user']);
        });
    }

    public function deletePost(Post $post): void
    {
        DB::transaction(function () use ($post): void {
            $post->tags()->detach();
            $post->delete();
        });
    }

    public function calculateReadingTimeMinutes(string $body, int $wordsPerMinute = 200): int
    {
        if ($wordsPerMinute < 1) {
            throw new InvalidArgumentException('Швидкість читання має бути не меншою за 1 слово на хвилину.');
        }

        $plain = trim((string) preg_replace('/\s+/u', ' ', strip_tags($body)));
        if ($plain === '') {
            return 0;
        }

        $words = preg_split('/\s+/u', $plain, -1, PREG_SPLIT_NO_EMPTY);
        $count = is_array($words) ? count($words) : 0;

        return (int) max(1, (int) ceil($count / $wordsPerMinute));
    }
}

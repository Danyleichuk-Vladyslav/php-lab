<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Tag;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TagService
{
    public function paginated(int $perPage = 10): LengthAwarePaginator
    {
        return Tag::query()
            ->withCount('posts')
            ->orderBy('name')
            ->paginate($perPage);
    }

    public function loadForShow(Tag $tag): Tag
    {
        return $tag->load(['posts' => function ($query): void {
            $query->with(['category', 'user'])->latest('published_at');
        }]);
    }

    public function createTag(array $data): Tag
    {
        return DB::transaction(function () use ($data): Tag {
            return Tag::create([
                'name' => $data['name'],
                'slug' => $data['slug'] ?? Str::slug($data['name']),
                'color' => $data['color'] ?? null,
            ]);
        });
    }

    public function updateTag(Tag $tag, array $data): Tag
    {
        return DB::transaction(function () use ($tag, $data): Tag {
            $tag->update([
                'name' => $data['name'],
                'slug' => $data['slug'] ?? Str::slug($data['name']),
                'color' => $data['color'] ?? null,
            ]);

            return $tag;
        });
    }

    public function deleteTag(Tag $tag): void
    {
        DB::transaction(function () use ($tag): void {
            $tag->posts()->detach();
            $tag->delete();
        });
    }
}

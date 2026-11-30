<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Category;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CategoryService
{
    public function paginated(int $perPage = 10): LengthAwarePaginator
    {
        return Category::query()
            ->withCount('posts')
            ->orderBy('name')
            ->paginate($perPage);
    }

    public function loadForShow(Category $category): Category
    {
        return $category->load(['posts' => function ($query): void {
            $query->with(['tags', 'user'])->latest('published_at');
        }]);
    }

    public function createCategory(array $data): Category
    {
        return DB::transaction(function () use ($data): Category {
            return Category::create([
                'name' => $data['name'],
                'slug' => $data['slug'] ?? Str::slug($data['name']),
                'description' => $data['description'] ?? null,
            ]);
        });
    }

    public function updateCategory(Category $category, array $data): Category
    {
        return DB::transaction(function () use ($category, $data): Category {
            $category->update([
                'name' => $data['name'],
                'slug' => $data['slug'] ?? Str::slug($data['name']),
                'description' => $data['description'] ?? null,
            ]);

            return $category;
        });
    }

    public function deleteCategory(Category $category): void
    {
        DB::transaction(function () use ($category): void {
            $category->delete();
        });
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Category\StoreCategoryRequest;
use App\Http\Requests\Category\UpdateCategoryRequest;
use App\Models\Category;
use App\Services\CategoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(private readonly CategoryService $categories) {}

    public function index(): View
    {
        $items = $this->categories->paginated();

        return view('categories.index', compact('items'));
    }

    public function create(): View
    {
        $this->authorize('create', Category::class);

        return view('categories.create');
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $this->authorize('create', Category::class);
        $this->categories->createCategory($request->validated());

        return redirect()
            ->route('categories.index')
            ->with('success', 'Категорію успішно створено!');
    }

    public function show(Category $category): View
    {
        return view('categories.show', ['item' => $this->categories->loadForShow($category)]);
    }

    public function edit(Category $category): View
    {
        $this->authorize('update', $category);

        return view('categories.edit', compact('category'));
    }

    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        $this->authorize('update', $category);
        $this->categories->updateCategory($category, $request->validated());

        return redirect()
            ->route('categories.index')
            ->with('success', 'Категорію успішно оновлено!');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $this->authorize('delete', $category);
        $this->categories->deleteCategory($category);

        return redirect()
            ->route('categories.index')
            ->with('success', 'Категорію успішно видалено!');
    }
}

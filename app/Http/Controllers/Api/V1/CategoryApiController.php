<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Category\StoreCategoryRequest;
use App\Http\Requests\Category\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Services\CategoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

class CategoryApiController extends Controller
{
    public function __construct(private readonly CategoryService $categories) {}

    #[OA\Get(path: '/categories', summary: 'Список категорій', tags: ['Categories'], responses: [new OA\Response(response: 200, description: 'OK')])]
    public function index(): AnonymousResourceCollection
    {
        return CategoryResource::collection($this->categories->paginated());
    }

    #[OA\Post(
        path: '/categories',
        summary: 'Створити категорію',
        security: [['bearerAuth' => []]],
        tags: ['Categories'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'Спорт'),
                    new OA\Property(property: 'slug', type: 'string', example: 'sport'),
                    new OA\Property(property: 'description', type: 'string', example: 'Спортивні новини'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Created'),
            new OA\Response(response: 401, description: 'Unauthorized'),
            new OA\Response(response: 422, description: 'Помилка валідації'),
        ]
    )]
    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $this->authorize('create', Category::class);
        $category = $this->categories->createCategory($request->validated());

        return (new CategoryResource($category))->response()->setStatusCode(201);
    }

    #[OA\Get(path: '/categories/{id}', summary: 'Показати категорію', tags: ['Categories'], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 200, description: 'OK')])]
    public function show(Category $category): CategoryResource
    {
        return new CategoryResource($this->categories->loadForShow($category));
    }

    #[OA\Put(
        path: '/categories/{id}',
        summary: 'Оновити категорію',
        security: [['bearerAuth' => []]],
        tags: ['Categories'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'Спорт'),
                    new OA\Property(property: 'slug', type: 'string', example: 'sport'),
                    new OA\Property(property: 'description', type: 'string', example: 'Спортивні новини'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'OK'),
            new OA\Response(response: 401, description: 'Unauthorized'),
            new OA\Response(response: 422, description: 'Помилка валідації'),
        ]
    )]
    public function update(UpdateCategoryRequest $request, Category $category): CategoryResource
    {
        $this->authorize('update', $category);

        return new CategoryResource($this->categories->updateCategory($category, $request->validated()));
    }

    #[OA\Delete(path: '/categories/{id}', summary: 'Видалити категорію', security: [['bearerAuth' => []]], tags: ['Categories'], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 204, description: 'Deleted'), new OA\Response(response: 401, description: 'Unauthorized')])]
    public function destroy(Category $category): JsonResponse
    {
        $this->authorize('delete', $category);
        $this->categories->deleteCategory($category);

        return response()->json(null, 204);
    }
}

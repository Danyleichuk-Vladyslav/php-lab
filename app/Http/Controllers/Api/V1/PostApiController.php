<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Post\StorePostRequest;
use App\Http\Requests\Post\UpdatePostRequest;
use App\Http\Resources\PostResource;
use App\Models\Post;
use App\Models\User;
use App\Services\PostService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

class PostApiController extends Controller
{
    public function __construct(private readonly PostService $posts) {}

    #[OA\Get(
        path: '/posts',
        summary: 'Список дописів',
        tags: ['Posts'],
        responses: [
            new OA\Response(response: 200, description: 'Список дописів'),
        ]
    )]
    public function index(): AnonymousResourceCollection
    {
        return PostResource::collection($this->posts->paginated());
    }

    #[OA\Post(
        path: '/posts',
        summary: 'Створити допис',
        security: [['bearerAuth' => []]],
        tags: ['Posts'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['category_id', 'title', 'body'],
                properties: [
                    new OA\Property(property: 'category_id', type: 'integer', example: 1),
                    new OA\Property(property: 'title', type: 'string', example: 'Мій допис'),
                    new OA\Property(property: 'body', type: 'string', example: 'Текст допису'),
                    new OA\Property(property: 'status', type: 'string', example: 'published'),
                    new OA\Property(property: 'tags', type: 'array', items: new OA\Items(type: 'integer')),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Допис створено'),
            new OA\Response(response: 401, description: 'Неавторизовано'),
            new OA\Response(response: 422, description: 'Помилка валідації'),
        ]
    )]
    public function store(StorePostRequest $request): JsonResponse
    {
        $this->authorize('create', Post::class);
        $post = $this->posts->createPost($request->validated(), $this->author($request));

        return (new PostResource($post))->response()->setStatusCode(201);
    }

    #[OA\Get(
        path: '/posts/{id}',
        summary: 'Показати допис',
        tags: ['Posts'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Допис'),
            new OA\Response(response: 404, description: 'Не знайдено'),
        ]
    )]
    public function show(Post $post): PostResource
    {
        return new PostResource($this->posts->loadForShow($post));
    }

    #[OA\Put(
        path: '/posts/{id}',
        summary: 'Оновити власний допис',
        security: [['bearerAuth' => []]],
        tags: ['Posts'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['category_id', 'title', 'body'],
                properties: [
                    new OA\Property(property: 'category_id', type: 'integer'),
                    new OA\Property(property: 'title', type: 'string'),
                    new OA\Property(property: 'body', type: 'string'),
                    new OA\Property(property: 'status', type: 'string'),
                    new OA\Property(property: 'tags', type: 'array', items: new OA\Items(type: 'integer')),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Оновлено'),
            new OA\Response(response: 401, description: 'Неавторизовано'),
            new OA\Response(response: 403, description: 'Заборонено (чужий допис)'),
            new OA\Response(response: 404, description: 'Не знайдено'),
        ]
    )]
    public function update(UpdatePostRequest $request, Post $post): PostResource
    {
        $this->authorize('update', $post);

        return new PostResource($this->posts->updatePost($post, $request->validated()));
    }

    #[OA\Delete(
        path: '/posts/{id}',
        summary: 'Видалити власний допис',
        security: [['bearerAuth' => []]],
        tags: ['Posts'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 204, description: 'Видалено'),
            new OA\Response(response: 401, description: 'Неавторизовано'),
            new OA\Response(response: 403, description: 'Заборонено'),
        ]
    )]
    public function destroy(Post $post): JsonResponse
    {
        $this->authorize('delete', $post);
        $this->posts->deletePost($post);

        return response()->json(null, 204);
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

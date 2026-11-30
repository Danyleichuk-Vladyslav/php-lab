<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tag\StoreTagRequest;
use App\Http\Requests\Tag\UpdateTagRequest;
use App\Http\Resources\TagResource;
use App\Models\Tag;
use App\Services\TagService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

class TagApiController extends Controller
{
    public function __construct(private readonly TagService $tags) {}

    #[OA\Get(path: '/tags', summary: 'Список тегів', tags: ['Tags'], responses: [new OA\Response(response: 200, description: 'OK')])]
    public function index(): AnonymousResourceCollection
    {
        return TagResource::collection($this->tags->paginated());
    }

    #[OA\Post(
        path: '/tags',
        summary: 'Створити тег',
        security: [['bearerAuth' => []]],
        tags: ['Tags'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'Laravel'),
                    new OA\Property(property: 'slug', type: 'string', example: 'laravel'),
                    new OA\Property(property: 'color', type: 'string', example: '#ff0000'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Created'),
            new OA\Response(response: 401, description: 'Unauthorized'),
            new OA\Response(response: 422, description: 'Помилка валідації'),
        ]
    )]
    public function store(StoreTagRequest $request): JsonResponse
    {
        $this->authorize('create', Tag::class);
        $tag = $this->tags->createTag($request->validated());

        return (new TagResource($tag))->response()->setStatusCode(201);
    }

    #[OA\Get(path: '/tags/{id}', summary: 'Показати тег', tags: ['Tags'], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 200, description: 'OK')])]
    public function show(Tag $tag): TagResource
    {
        return new TagResource($this->tags->loadForShow($tag));
    }

    #[OA\Put(
        path: '/tags/{id}',
        summary: 'Оновити тег',
        security: [['bearerAuth' => []]],
        tags: ['Tags'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'Laravel'),
                    new OA\Property(property: 'slug', type: 'string', example: 'laravel'),
                    new OA\Property(property: 'color', type: 'string', example: '#ff0000'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'OK'),
            new OA\Response(response: 401, description: 'Unauthorized'),
            new OA\Response(response: 422, description: 'Помилка валідації'),
        ]
    )]
    public function update(UpdateTagRequest $request, Tag $tag): TagResource
    {
        $this->authorize('update', $tag);

        return new TagResource($this->tags->updateTag($tag, $request->validated()));
    }

    #[OA\Delete(path: '/tags/{id}', summary: 'Видалити тег', security: [['bearerAuth' => []]], tags: ['Tags'], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 204, description: 'Deleted'), new OA\Response(response: 401, description: 'Unauthorized')])]
    public function destroy(Tag $tag): JsonResponse
    {
        $this->authorize('delete', $tag);
        $this->tags->deleteTag($tag);

        return response()->json(null, 204);
    }
}

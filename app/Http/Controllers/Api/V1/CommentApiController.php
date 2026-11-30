<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Comment\StoreCommentRequest;
use App\Http\Requests\Comment\UpdateCommentRequest;
use App\Http\Resources\CommentResource;
use App\Models\Comment;
use App\Models\User;
use App\Services\CommentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

class CommentApiController extends Controller
{
    public function __construct(private readonly CommentService $comments) {}

    #[OA\Get(path: '/comments', summary: 'Список коментарів', tags: ['Comments'], responses: [new OA\Response(response: 200, description: 'OK')])]
    public function index(): AnonymousResourceCollection
    {
        return CommentResource::collection($this->comments->paginated());
    }

    #[OA\Post(
        path: '/comments',
        summary: 'Створити коментар',
        security: [['bearerAuth' => []]],
        tags: ['Comments'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['post_id', 'body'],
                properties: [
                    new OA\Property(property: 'post_id', type: 'integer', example: 1),
                    new OA\Property(property: 'body', type: 'string', example: 'Цікавий допис'),
                    new OA\Property(property: 'status', type: 'string', example: 'visible'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Created'),
            new OA\Response(response: 401, description: 'Unauthorized'),
            new OA\Response(response: 422, description: 'Помилка валідації'),
        ]
    )]
    public function store(StoreCommentRequest $request): JsonResponse
    {
        $this->authorize('create', Comment::class);
        $comment = $this->comments->createComment($request->validated(), $this->author($request));

        return (new CommentResource($comment))->response()->setStatusCode(201);
    }

    #[OA\Get(path: '/comments/{id}', summary: 'Показати коментар', tags: ['Comments'], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 200, description: 'OK')])]
    public function show(Comment $comment): CommentResource
    {
        return new CommentResource($this->comments->loadForShow($comment));
    }

    #[OA\Put(
        path: '/comments/{id}',
        summary: 'Оновити власний коментар',
        security: [['bearerAuth' => []]],
        tags: ['Comments'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['post_id', 'body'],
                properties: [
                    new OA\Property(property: 'post_id', type: 'integer', example: 1),
                    new OA\Property(property: 'body', type: 'string', example: 'Оновлений коментар'),
                    new OA\Property(property: 'status', type: 'string', example: 'visible'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'OK'),
            new OA\Response(response: 401, description: 'Unauthorized'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 422, description: 'Помилка валідації'),
        ]
    )]
    public function update(UpdateCommentRequest $request, Comment $comment): CommentResource
    {
        $this->authorize('update', $comment);

        return new CommentResource($this->comments->updateComment($comment, $request->validated()));
    }

    #[OA\Delete(path: '/comments/{id}', summary: 'Видалити власний коментар', security: [['bearerAuth' => []]], tags: ['Comments'], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 204, description: 'Deleted'), new OA\Response(response: 401, description: 'Unauthorized'), new OA\Response(response: 403, description: 'Forbidden')])]
    public function destroy(Comment $comment): JsonResponse
    {
        $this->authorize('delete', $comment);
        $this->comments->deleteComment($comment);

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

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Attachment\StoreAttachmentRequest;
use App\Http\Requests\Attachment\UpdateAttachmentRequest;
use App\Http\Resources\AttachmentResource;
use App\Models\Attachment;
use App\Models\Post;
use App\Services\AttachmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

class AttachmentApiController extends Controller
{
    public function __construct(private readonly AttachmentService $attachments) {}

    #[OA\Get(path: '/attachments', summary: 'Список вкладень', tags: ['Attachments'], responses: [new OA\Response(response: 200, description: 'OK')])]
    public function index(): AnonymousResourceCollection
    {
        return AttachmentResource::collection($this->attachments->paginated());
    }

    #[OA\Post(
        path: '/attachments',
        summary: 'Створити вкладення до власного допису',
        security: [['bearerAuth' => []]],
        tags: ['Attachments'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['post_id', 'file_name', 'mime_type', 'size_bytes', 'path'],
                properties: [
                    new OA\Property(property: 'post_id', type: 'integer', example: 1),
                    new OA\Property(property: 'file_name', type: 'string', example: 'photo.jpg'),
                    new OA\Property(property: 'mime_type', type: 'string', example: 'image/jpeg'),
                    new OA\Property(property: 'size_bytes', type: 'integer', example: 12000),
                    new OA\Property(property: 'path', type: 'string', example: 'uploads/photo.jpg'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Created'),
            new OA\Response(response: 401, description: 'Unauthorized'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 422, description: 'Помилка валідації'),
        ]
    )]
    public function store(StoreAttachmentRequest $request): JsonResponse
    {
        $this->authorize('create', Attachment::class);
        $post = Post::query()->findOrFail($request->validated('post_id'));
        $this->authorize('update', $post);
        $attachment = $this->attachments->createAttachment($request->validated());

        return (new AttachmentResource($attachment))->response()->setStatusCode(201);
    }

    #[OA\Get(path: '/attachments/{id}', summary: 'Показати вкладення', tags: ['Attachments'], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 200, description: 'OK')])]
    public function show(Attachment $attachment): AttachmentResource
    {
        return new AttachmentResource($this->attachments->loadForShow($attachment));
    }

    #[OA\Put(
        path: '/attachments/{id}',
        summary: 'Оновити вкладення',
        security: [['bearerAuth' => []]],
        tags: ['Attachments'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['post_id', 'file_name', 'mime_type', 'size_bytes', 'path'],
                properties: [
                    new OA\Property(property: 'post_id', type: 'integer', example: 1),
                    new OA\Property(property: 'file_name', type: 'string', example: 'photo.jpg'),
                    new OA\Property(property: 'mime_type', type: 'string', example: 'image/jpeg'),
                    new OA\Property(property: 'size_bytes', type: 'integer', example: 12000),
                    new OA\Property(property: 'path', type: 'string', example: 'uploads/photo.jpg'),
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
    public function update(UpdateAttachmentRequest $request, Attachment $attachment): AttachmentResource
    {
        $this->authorize('update', $attachment);
        $post = Post::query()->findOrFail($request->validated('post_id'));
        $this->authorize('update', $post);

        return new AttachmentResource($this->attachments->updateAttachment($attachment, $request->validated()));
    }

    #[OA\Delete(path: '/attachments/{id}', summary: 'Видалити вкладення', security: [['bearerAuth' => []]], tags: ['Attachments'], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 204, description: 'Deleted'), new OA\Response(response: 401, description: 'Unauthorized'), new OA\Response(response: 403, description: 'Forbidden')])]
    public function destroy(Attachment $attachment): JsonResponse
    {
        $this->authorize('delete', $attachment);
        $this->attachments->deleteAttachment($attachment);

        return response()->json(null, 204);
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\StoreProfileRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Http\Resources\ProfileResource;
use App\Models\Profile;
use App\Models\User;
use App\Services\ProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

class ProfileApiController extends Controller
{
    public function __construct(private readonly ProfileService $profiles) {}

    #[OA\Get(path: '/profiles', summary: 'Список профілів', tags: ['Profiles'], responses: [new OA\Response(response: 200, description: 'OK')])]
    public function index(): AnonymousResourceCollection
    {
        return ProfileResource::collection($this->profiles->paginated());
    }

    #[OA\Post(
        path: '/profiles',
        summary: 'Створити власний профіль',
        security: [['bearerAuth' => []]],
        tags: ['Profiles'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'pen_name', type: 'string', example: 'Автор Один'),
                    new OA\Property(property: 'biography', type: 'string', example: 'Коротко про себе'),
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
    public function store(StoreProfileRequest $request): JsonResponse
    {
        $this->authorize('create', Profile::class);
        $profile = $this->profiles->createProfile($request->validated(), $this->owner($request));

        return (new ProfileResource($profile))->response()->setStatusCode(201);
    }

    #[OA\Get(path: '/profiles/{id}', summary: 'Показати профіль', tags: ['Profiles'], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 200, description: 'OK')])]
    public function show(Profile $profile): ProfileResource
    {
        return new ProfileResource($this->profiles->loadForShow($profile));
    }

    #[OA\Put(
        path: '/profiles/{id}',
        summary: 'Оновити власний профіль',
        security: [['bearerAuth' => []]],
        tags: ['Profiles'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'pen_name', type: 'string', example: 'Автор Один'),
                    new OA\Property(property: 'biography', type: 'string', example: 'Коротко про себе'),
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
    public function update(UpdateProfileRequest $request, Profile $profile): ProfileResource
    {
        $this->authorize('update', $profile);

        return new ProfileResource($this->profiles->updateProfile($profile, $request->validated()));
    }

    #[OA\Delete(path: '/profiles/{id}', summary: 'Видалити власний профіль', security: [['bearerAuth' => []]], tags: ['Profiles'], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 204, description: 'Deleted'), new OA\Response(response: 401, description: 'Unauthorized'), new OA\Response(response: 403, description: 'Forbidden')])]
    public function destroy(Profile $profile): JsonResponse
    {
        $this->authorize('delete', $profile);
        $this->profiles->deleteProfile($profile);

        return response()->json(null, 204);
    }

    private function owner(Request $request): User
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(401);
        }

        return $user;
    }
}

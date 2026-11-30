<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\AttachmentApiController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CategoryApiController;
use App\Http\Controllers\Api\V1\CommentApiController;
use App\Http\Controllers\Api\V1\PostApiController;
use App\Http\Controllers\Api\V1\ProfileApiController;
use App\Http\Controllers\Api\V1\TagApiController;
use Illuminate\Support\Facades\Route;

$resources = [
    'posts' => PostApiController::class,
    'categories' => CategoryApiController::class,
    'tags' => TagApiController::class,
    'comments' => CommentApiController::class,
    'attachments' => AttachmentApiController::class,
    'profiles' => ProfileApiController::class,
];

Route::prefix('v1')->group(function () use ($resources): void {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    foreach ($resources as $uri => $controller) {
        Route::apiResource($uri, $controller)->only(['index', 'show'])->names([
            'index' => "api.v1.{$uri}.index",
            'show' => "api.v1.{$uri}.show",
        ]);
    }

    Route::middleware('auth:sanctum')->group(function () use ($resources): void {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);

        foreach ($resources as $uri => $controller) {
            Route::apiResource($uri, $controller)->except(['index', 'show'])->names([
                'store' => "api.v1.{$uri}.store",
                'update' => "api.v1.{$uri}.update",
                'destroy' => "api.v1.{$uri}.destroy",
            ]);
        }
    });
});

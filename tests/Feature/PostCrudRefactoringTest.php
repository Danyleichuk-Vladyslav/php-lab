<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\SendPostCreatedNotificationJob;
use App\Models\Category;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PostCrudRefactoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_create_post_with_tags_and_dispatch_job(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        $category = Category::factory()->create();
        $tags = Tag::factory()->count(2)->create();

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/posts', [
            'category_id' => $category->id,
            'title' => 'Архітектурний допис',
            'body' => 'Текст допису після винесення логіки в сервіс.',
            'tags' => $tags->pluck('id')->all(),
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.title', 'Архітектурний допис');

        $this->assertDatabaseHas('posts', [
            'title' => 'Архітектурний допис',
            'user_id' => $user->id,
        ]);
        $this->assertDatabaseCount('post_tag', 2);
        Queue::assertPushed(SendPostCreatedNotificationJob::class);
    }

    public function test_web_and_api_controllers_produce_identical_database_state(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        $category = Category::factory()->create();

        $webResponse = $this->actingAs($user)->post('/posts', [
            'category_id' => $category->id,
            'title' => 'Допис через Web',
            'body' => 'Той самий сервіс обслуговує Blade-форму.',
        ]);

        $webResponse->assertRedirect();

        Sanctum::actingAs($user);

        $apiResponse = $this->postJson('/api/v1/posts', [
            'category_id' => $category->id,
            'title' => 'Допис через API',
            'body' => 'Той самий сервіс обслуговує REST-клієнт.',
        ]);

        $apiResponse->assertCreated();
        $this->assertDatabaseCount('posts', 2);
        Queue::assertPushed(SendPostCreatedNotificationJob::class, 2);
    }
}

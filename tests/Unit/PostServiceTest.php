<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\PostService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class PostServiceTest extends TestCase
{
    private PostService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new PostService;
    }

    public function test_calculates_reading_time_from_word_count(): void
    {
        $body = trim(str_repeat('слово ', 400));

        $this->assertSame(2, $this->service->calculateReadingTimeMinutes($body, 200));
    }

    public function test_throws_exception_for_invalid_reading_speed(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->calculateReadingTimeMinutes('Текст допису', 0);
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use RuntimeException;

class HomeController extends Controller
{
    public function index(): View
    {
        session()->forget('url.intended');

        return view('home');
    }

    public function health(): JsonResponse
    {
        return response()->json([
            'status' => 'OK',
            'timestamp' => now(),
        ]);
    }

    public function about(): JsonResponse
    {
        return response()->json([
            'project' => 'Інтернет-блог',
            'lab' => 9,
            'framework' => 'Laravel',
        ]);
    }

    public function sentryTest(): never
    {
        abort_unless(app()->isLocal(), 404);

        throw new RuntimeException('Тестовий виняток для перевірки інтеграції Sentry (ЛР №9)');
    }
}

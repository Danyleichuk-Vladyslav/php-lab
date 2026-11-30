<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Profile;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class WebAuthController extends Controller
{
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            if ($this->intendedTargetIsForbidden($request)) {
                $request->session()->forget('url.intended');

                return redirect()
                    ->route('posts.index')
                    ->with('success', 'Ви успішно увійшли в систему!');
            }

            return redirect()
                ->intended(route('posts.index'))
                ->with('success', 'Ви успішно увійшли в систему!');
        }

        return back()
            ->withErrors([
                'email' => 'Надані облікові дані не збігаються з нашими записами.',
            ])
            ->onlyInput('email');
    }

    public function showRegisterForm(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => 'author',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('posts.index')
            ->with('success', 'Реєстрацію успішно завершено!');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('home')
            ->with('success', 'Ви вийшли із системи.');
    }

    private function intendedTargetIsForbidden(Request $request): bool
    {
        $url = $request->session()->get('url.intended');
        if (! is_string($url) || $url === '') {
            return false;
        }

        $path = parse_url($url, PHP_URL_PATH);
        if (! is_string($path) || $path === '') {
            return false;
        }

        try {
            $route = Route::getRoutes()->match(Request::create($path, 'GET'));
        } catch (NotFoundHttpException) {
            return false;
        }

        $name = (string) $route->getName();
        $user = $request->user();
        if ($user === null) {
            return true;
        }

        $modelClass = $this->modelClassFromRoute($name);
        if ($modelClass === null) {
            return false;
        }

        if (str_ends_with($name, '.create')) {
            return ! $user->can('create', $modelClass);
        }

        if (! str_ends_with($name, '.edit')) {
            return false;
        }

        $id = collect($route->parameters())->first();
        if (! is_scalar($id)) {
            return false;
        }

        $model = $modelClass::query()->find($id);

        return ! $model instanceof Model || ! $user->can('update', $model);
    }

    private function modelClassFromRoute(string $name): ?string
    {
        $resource = strtok($name, '.');

        return match ($resource) {
            'posts' => Post::class,
            'comments' => Comment::class,
            'profiles' => Profile::class,
            'categories' => Category::class,
            'tags' => Tag::class,
            'attachments' => Attachment::class,
            default => null,
        };
    }
}

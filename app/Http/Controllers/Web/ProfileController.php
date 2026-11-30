<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\StoreProfileRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Models\Profile;
use App\Models\User;
use App\Services\ProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(private readonly ProfileService $profiles) {}

    public function index(): View
    {
        $items = $this->profiles->paginated();

        return view('profiles.index', compact('items'));
    }

    public function create(): View
    {
        $this->authorize('create', Profile::class);

        return view('profiles.create');
    }

    public function store(StoreProfileRequest $request): RedirectResponse
    {
        $this->authorize('create', Profile::class);
        $this->profiles->createProfile($request->validated(), $this->owner($request));

        return redirect()
            ->route('profiles.index')
            ->with('success', 'Профіль успішно створено!');
    }

    public function show(Profile $profile): View
    {
        return view('profiles.show', ['item' => $this->profiles->loadForShow($profile)]);
    }

    public function edit(Profile $profile): View
    {
        $this->authorize('update', $profile);

        return view('profiles.edit', compact('profile'));
    }

    public function update(UpdateProfileRequest $request, Profile $profile): RedirectResponse
    {
        $this->authorize('update', $profile);
        $this->profiles->updateProfile($profile, $request->validated());

        return redirect()
            ->route('profiles.index')
            ->with('success', 'Профіль успішно оновлено!');
    }

    public function destroy(Profile $profile): RedirectResponse
    {
        $this->authorize('delete', $profile);
        $this->profiles->deleteProfile($profile);

        return redirect()
            ->route('profiles.index')
            ->with('success', 'Профіль успішно видалено!');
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

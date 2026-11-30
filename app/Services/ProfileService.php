<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ProfileService
{
    public function paginated(int $perPage = 10): LengthAwarePaginator
    {
        return Profile::query()
            ->with('user')
            ->orderBy('id')
            ->paginate($perPage);
    }

    public function loadForShow(Profile $profile): Profile
    {
        return $profile->load('user');
    }

    public function createProfile(array $data, User $owner): Profile
    {
        return DB::transaction(function () use ($data, $owner): Profile {
            $profile = Profile::create([
                'user_id' => $owner->id,
                'pen_name' => $data['pen_name'] ?? null,
                'biography' => $data['biography'] ?? null,
                'posts_count' => 0,
                'rating' => 0,
            ]);

            return $profile->load('user');
        });
    }

    public function updateProfile(Profile $profile, array $data): Profile
    {
        return DB::transaction(function () use ($profile, $data): Profile {
            $profile->update([
                'pen_name' => $data['pen_name'] ?? null,
                'biography' => $data['biography'] ?? null,
            ]);

            return $profile->load('user');
        });
    }

    public function deleteProfile(Profile $profile): void
    {
        DB::transaction(function () use ($profile): void {
            $profile->delete();
        });
    }
}

<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Attachment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class AttachmentService
{
    public function paginated(?int $postId = null, int $perPage = 10): LengthAwarePaginator
    {
        $query = Attachment::query()->with('post')->latest();

        if ($postId) {
            $query->where('post_id', $postId);
        }

        return $query->paginate($perPage)->withQueryString();
    }

    public function loadForShow(Attachment $attachment): Attachment
    {
        return $attachment->load('post');
    }

    public function createAttachment(array $data): Attachment
    {
        return DB::transaction(function () use ($data): Attachment {
            $attachment = Attachment::create($data);

            return $attachment->load('post');
        });
    }

    public function updateAttachment(Attachment $attachment, array $data): Attachment
    {
        return DB::transaction(function () use ($attachment, $data): Attachment {
            $attachment->update($data);

            return $attachment->load('post');
        });
    }

    public function deleteAttachment(Attachment $attachment): void
    {
        DB::transaction(function () use ($attachment): void {
            $attachment->delete();
        });
    }
}

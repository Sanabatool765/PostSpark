<?php

namespace App\Repositories;

use App\Models\PublishedPost;
use Illuminate\Support\Collection;

class PublishedPostRepository
{
    public function forUser(int $userId, int $limit = 20): Collection
    {
        return PublishedPost::where('user_id', $userId)
            ->latest()
            ->limit($limit)
            ->get();
    }

    public function forVariation(int $variationId): Collection
    {
        return PublishedPost::where('variation_id', $variationId)->latest()->get();
    }

    public function createPublished(array $attributes, string $externalPostId, ?string $externalPostUrl): PublishedPost
    {
        return PublishedPost::create(array_merge($attributes, [
            'status' => 'published',
            'external_post_id' => $externalPostId,
            'external_post_url' => $externalPostUrl,
            'published_at' => now(),
        ]));
    }

    public function createFailed(array $attributes, string $errorMessage): PublishedPost
    {
        return PublishedPost::create(array_merge($attributes, [
            'status' => 'failed',
            'error_message' => $errorMessage,
        ]));
    }
}

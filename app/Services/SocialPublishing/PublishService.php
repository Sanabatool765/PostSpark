<?php

namespace App\Services\SocialPublishing;

use App\Models\GeneratedImage;
use App\Models\PublishedPost;
use App\Models\SocialAccount;
use App\Models\Variation;
use App\Repositories\PublishedPostRepository;

class PublishService
{
    public function __construct(
        private PublishManager $manager,
        private PublishedPostRepository $posts,
    ) {
    }

    /**
     * $caption/$hashtags are taken from the caller (the client's current
     * on-screen text) rather than re-read from $variation - a caption edited
     * inline in the Generator only lives in Livewire's in-memory state until
     * explicitly saved elsewhere, so re-deriving from the Variation row here
     * could silently publish stale text.
     *
     * @throws \App\Exceptions\SocialPublishingException
     */
    public function publish(SocialAccount $account, Variation $variation, string $caption, ?string $hashtags, ?GeneratedImage $image = null): PublishedPost
    {
        $attributes = [
            'user_id' => $variation->generation->user_id,
            'social_account_id' => $account->id,
            'variation_id' => $variation->id,
            'generated_image_id' => $image?->id,
            'caption' => $caption,
            'hashtags' => $hashtags,
            'platform' => $account->platform,
        ];

        // Hashtags are just part of the post text as far as every platform's
        // publish API is concerned - stored separately above for display/audit,
        // combined here only at the point of actually calling the driver.
        $fullText = trim($caption."\n\n".($hashtags ?? ''));

        try {
            $result = $this->manager->driver($account->platform)->publish(
                $account,
                $fullText,
                $image?->image_path,
            );

            return $this->posts->createPublished($attributes, $result['external_post_id'], $result['external_post_url']);
        } catch (\Throwable $e) {
            $this->posts->createFailed($attributes, $e->getMessage());

            throw $e;
        }
    }
}

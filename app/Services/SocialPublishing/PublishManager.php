<?php

namespace App\Services\SocialPublishing;

use App\Contracts\PublishProviderInterface;
use App\Exceptions\SocialPublishingException;

class PublishManager
{
    /**
     * The one place in the codebase that knows which platform maps to which
     * provider/driver. Everything else - the manager's own driver()
     * below, and any caller that needs to store a provider name - goes
     * through this rather than re-deriving it.
     */
    public function providerFor(string $platform): string
    {
        return match ($platform) {
            'facebook', 'instagram' => 'meta',
            'linkedin' => 'linkedin',
            'x' => 'x',
            default => throw new SocialPublishingException("Unsupported publishing platform: [{$platform}]"),
        };
    }

    /**
     * Callers only ever talk to the PublishProviderInterface this returns -
     * they never instantiate a driver class or check a provider name themselves.
     */
    public function driver(string $platform): PublishProviderInterface
    {
        $provider = $this->providerFor($platform);
        $config = config("social_publishing.providers.{$provider}", []);

        return match ($provider) {
            // MetaGraphDriver doesn't need $platform - one connect flow
            // detects both Facebook Pages and their linked Instagram
            // accounts regardless of which "platform" route triggered it.
            'meta' => new MetaGraphDriver($config),
            'linkedin' => new LinkedInDriver($config),
            'x' => new TwitterDriver($config),
        };
    }
}

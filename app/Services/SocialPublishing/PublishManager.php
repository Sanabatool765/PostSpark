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
            // Meta's OAuth/account-lookup differs by platform (Facebook Page
            // vs. linked Instagram Business account) even though both share
            // one driver class - see MetaGraphDriver's constructor docblock.
            'meta' => new MetaGraphDriver($config, $platform),
            'linkedin' => new LinkedInDriver($config),
            'x' => new TwitterDriver($config),
        };
    }
}

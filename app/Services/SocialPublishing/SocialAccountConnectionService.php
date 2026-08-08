<?php

namespace App\Services\SocialPublishing;

use App\Models\SocialAccount;
use App\Repositories\SocialAccountRepository;

class SocialAccountConnectionService
{
    public function __construct(
        private PublishManager $manager,
        private SocialAccountRepository $accounts,
    ) {
    }

    /**
     * @throws \App\Exceptions\SocialPublishingException
     */
    public function getAuthorizationUrl(string $platform, string $redirectUri, string $state): string
    {
        return $this->manager->driver($platform)->getAuthorizationUrl($redirectUri, $state);
    }

    /**
     * @throws \App\Exceptions\SocialPublishingException
     */
    public function connect(int $userId, ?int $teamId, string $platform, string $code, string $redirectUri): SocialAccount
    {
        $data = $this->manager->driver($platform)->handleCallback($code, $redirectUri);
        $provider = $this->manager->providerFor($platform);

        return $this->accounts->createOrUpdateFromCallback($userId, $teamId, $provider, $data);
    }

    public function disconnect(SocialAccount $account): void
    {
        $this->accounts->disconnect($account);
    }
}

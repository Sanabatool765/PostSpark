<?php

namespace App\Services\SocialPublishing;

use App\Models\SocialAccount;
use App\Repositories\SocialAccountRepository;
use Illuminate\Support\Collection;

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
     * A single OAuth grant can resolve more than one connectable account
     * (Meta: a Facebook Page plus its linked Instagram Business account) -
     * every one of them gets its own SocialAccount row here. Which one to
     * actually publish to is chosen later, at publish time.
     *
     * @return Collection<int, SocialAccount>
     *
     * @throws \App\Exceptions\SocialPublishingException
     */
    public function connect(int $userId, ?int $teamId, string $platform, string $code, string $redirectUri): Collection
    {
        $results = $this->manager->driver($platform)->handleCallback($code, $redirectUri);
        $provider = $this->manager->providerFor($platform);

        return collect($results)->map(
            fn (array $data) => $this->accounts->createOrUpdateFromCallback($userId, $teamId, $provider, $data)
        );
    }

    public function disconnect(SocialAccount $account): void
    {
        $this->accounts->disconnect($account);
    }
}

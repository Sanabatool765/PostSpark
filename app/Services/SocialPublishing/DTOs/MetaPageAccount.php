<?php

namespace App\Services\SocialPublishing\DTOs;

/**
 * One Page from Meta's /me/accounts response - a typed shape for the
 * driver's internal use, kept separate from the array shape
 * PublishProviderInterface::handleCallback() has to return.
 */
final class MetaPageAccount
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $accessToken,
    ) {
    }

    public static function fromGraphResponse(array $data): self
    {
        return new self(
            id: (string) $data['id'],
            name: (string) $data['name'],
            accessToken: (string) $data['access_token'],
        );
    }
}

<?php

namespace App\Services\SocialPublishing\DTOs;

final class LinkedInProfile
{
    public function __construct(
        public readonly string $memberId,
        public readonly string $name,
    ) {
    }

    public static function fromUserinfoResponse(array $data): self
    {
        return new self(
            // OpenID Connect's `sub` claim is the LinkedIn member ID - the
            // same value used in the "urn:li:person:{id}" author URN required
            // by the Posts/UGC API.
            memberId: (string) $data['sub'],
            name: (string) ($data['name'] ?? 'LinkedIn Member'),
        );
    }
}

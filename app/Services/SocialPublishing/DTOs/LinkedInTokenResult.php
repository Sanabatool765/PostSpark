<?php

namespace App\Services\SocialPublishing\DTOs;

use Illuminate\Support\Carbon;

final class LinkedInTokenResult
{
    public function __construct(
        public readonly string $accessToken,
        public readonly ?string $refreshToken,
        public readonly ?Carbon $expiresAt,
    ) {
    }

    public static function fromTokenResponse(array $data): self
    {
        return new self(
            accessToken: (string) $data['access_token'],
            // Only present at all if LinkedIn has approved this app for the
            // "Programmatic Refresh Tokens" product - see docs/social-publishing.md.
            refreshToken: $data['refresh_token'] ?? null,
            expiresAt: isset($data['expires_in'])
                ? Carbon::now()->addSeconds((int) $data['expires_in'])
                : null,
        );
    }
}

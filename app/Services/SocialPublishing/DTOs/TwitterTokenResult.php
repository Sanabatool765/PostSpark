<?php

namespace App\Services\SocialPublishing\DTOs;

use Illuminate\Support\Carbon;

final class TwitterTokenResult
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
            // Present whenever the offline.access scope was granted -
            // unlike LinkedIn, X does not gate this behind separate app approval.
            refreshToken: $data['refresh_token'] ?? null,
            expiresAt: isset($data['expires_in'])
                ? Carbon::now()->addSeconds((int) $data['expires_in'])
                : null,
        );
    }
}

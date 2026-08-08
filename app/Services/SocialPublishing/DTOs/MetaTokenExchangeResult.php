<?php

namespace App\Services\SocialPublishing\DTOs;

use Illuminate\Support\Carbon;

final class MetaTokenExchangeResult
{
    public function __construct(
        public readonly string $accessToken,
        public readonly ?Carbon $expiresAt,
    ) {
    }

    public static function fromGraphResponse(array $data): self
    {
        return new self(
            accessToken: (string) $data['access_token'],
            expiresAt: isset($data['expires_in']) && $data['expires_in'] > 0
                ? Carbon::now()->addSeconds((int) $data['expires_in'])
                : null,
        );
    }
}

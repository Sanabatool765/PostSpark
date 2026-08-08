<?php

namespace App\Services\SocialPublishing\DTOs;

final class TwitterUser
{
    public function __construct(
        public readonly string $id,
        public readonly string $username,
        public readonly string $name,
    ) {
    }

    public static function fromApiResponse(array $data): self
    {
        $user = $data['data'] ?? $data;

        return new self(
            id: (string) $user['id'],
            username: (string) $user['username'],
            name: (string) ($user['name'] ?? $user['username']),
        );
    }
}

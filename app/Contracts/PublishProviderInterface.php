<?php

namespace App\Contracts;

use App\Models\SocialAccount;

interface PublishProviderInterface
{
    /**
     * The URL to send the user to in order to authorize PostSpark against
     * their account on this platform.
     */
    public function getAuthorizationUrl(string $redirectUri, string $state): string;

    /**
     * Exchange the OAuth callback's authorization code for tokens, and fetch
     * enough account identity to create one or more SocialAccount rows.
     *
     * A list, not a single account, because one OAuth grant can legitimately
     * unlock several publishable destinations at once - e.g. Meta's callback
     * can return a Facebook Page *and* its linked Instagram Business account
     * from the same authorization.
     *
     * @return list<array{
     *     platform: string,
     *     external_account_id: string,
     *     account_name: string,
     *     access_token: string,
     *     refresh_token: ?string,
     *     token_expires_at: ?\Illuminate\Support\Carbon,
     * }>
     *
     * @throws \App\Exceptions\SocialPublishingException
     */
    public function handleCallback(string $code, string $redirectUri): array;

    /**
     * Publish a caption (with an optional image) to the given connected account.
     *
     * @return array{external_post_id: string, external_post_url: ?string}
     *
     * @throws \App\Exceptions\SocialPublishingException
     */
    public function publish(SocialAccount $account, string $caption, ?string $imagePath = null): array;
}

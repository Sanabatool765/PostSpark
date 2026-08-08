<?php

namespace App\Services\SocialPublishing;

use App\Contracts\PublishProviderInterface;
use App\Exceptions\ConfigurationException;
use App\Exceptions\SocialPublishingException;
use App\Models\SocialAccount;
use App\Services\SocialPublishing\DTOs\MetaPageAccount;
use App\Services\SocialPublishing\DTOs\MetaTokenExchangeResult;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * Real Meta Graph API integration (Facebook Pages + Instagram Business
 * accounts, both authorized through the same Facebook Login OAuth dialog).
 *
 * Known, deliberate scope limits (see docs/social-publishing.md for detail):
 * - Connects the *first* Page returned by /me/accounts. Supporting "pick
 *   which Page" would need PublishProviderInterface::handleCallback() to
 *   return a list instead of one account, which is out of scope here.
 * - Instagram has no text-only post in the Graph API - publish() throws a
 *   clear SocialPublishingException rather than a confusing API error if
 *   no image is provided for an Instagram account.
 */
class MetaGraphDriver implements PublishProviderInterface
{
    private const AUTH_BASE_URL = 'https://www.facebook.com';

    private const GRAPH_BASE_URL = 'https://graph.facebook.com';

    /**
     * @param  string  $platform  'facebook' | 'instagram' - which target this
     *                            instance is authorizing/connecting for. Not
     *                            part of PublishProviderInterface; PublishManager
     *                            passes it at construction time since Meta's
     *                            OAuth/account-lookup differs by platform even
     *                            though both share one driver class.
     */
    public function __construct(
        private array $config,
        private string $platform,
    ) {
    }

    public function getAuthorizationUrl(string $redirectUri, string $state): string
    {
        $this->assertConfigured();

        return self::AUTH_BASE_URL.'/'.$this->graphVersion().'/dialog/oauth?'.http_build_query([
            'client_id' => $this->config['client_id'],
            'redirect_uri' => $redirectUri,
            'state' => $state,
            'response_type' => 'code',
            'scope' => $this->scopesFor($this->platform),
        ]);
    }

    public function handleCallback(string $code, string $redirectUri): array
    {
        $this->assertConfigured();

        $shortLived = $this->exchangeCodeForToken($code, $redirectUri);
        $longLived = $this->exchangeForLongLivedToken($shortLived->accessToken);
        $pages = $this->fetchPages($longLived->accessToken);

        if (empty($pages)) {
            throw new SocialPublishingException('No Facebook Pages are available on this account. Publishing requires managing at least one Page.');
        }

        $page = $pages[0];

        return $this->platform === 'instagram'
            ? $this->buildInstagramAccountResult($page)
            : $this->buildFacebookAccountResult($page);
    }

    public function publish(SocialAccount $account, string $caption, ?string $imagePath = null): array
    {
        $this->assertConfigured();

        return $account->platform === 'instagram'
            ? $this->publishToInstagram($account, $caption, $imagePath)
            : $this->publishToFacebook($account, $caption, $imagePath);
    }

    /**
     * Not part of PublishProviderInterface - available for a future scheduled
     * job to proactively refresh long-lived *user* tokens before their ~60 day
     * expiry. Page tokens (what's actually stored/used for publishing) derived
     * from a long-lived user token do not expire under normal conditions, so
     * this isn't currently invoked anywhere in the publish path itself.
     */
    public function refreshLongLivedUserToken(string $currentToken): MetaTokenExchangeResult
    {
        $this->assertConfigured();

        return $this->exchangeForLongLivedToken($currentToken);
    }

    // ── OAuth internals ──────────────────────────────────────────────

    private function exchangeCodeForToken(string $code, string $redirectUri): MetaTokenExchangeResult
    {
        $response = $this->request('GET', '/oauth/access_token', [
            'client_id' => $this->config['client_id'],
            'client_secret' => $this->config['client_secret'],
            'redirect_uri' => $redirectUri,
            'code' => $code,
        ]);

        return MetaTokenExchangeResult::fromGraphResponse($response->json());
    }

    private function exchangeForLongLivedToken(string $shortLivedToken): MetaTokenExchangeResult
    {
        $response = $this->request('GET', '/oauth/access_token', [
            'grant_type' => 'fb_exchange_token',
            'client_id' => $this->config['client_id'],
            'client_secret' => $this->config['client_secret'],
            'fb_exchange_token' => $shortLivedToken,
        ]);

        return MetaTokenExchangeResult::fromGraphResponse($response->json());
    }

    /**
     * @return MetaPageAccount[]
     */
    private function fetchPages(string $userAccessToken): array
    {
        $response = $this->request('GET', '/me/accounts', [
            'access_token' => $userAccessToken,
        ]);

        return array_map(
            fn (array $page) => MetaPageAccount::fromGraphResponse($page),
            $response->json('data', [])
        );
    }

    private function buildFacebookAccountResult(MetaPageAccount $page): array
    {
        return [
            'platform' => 'facebook',
            'external_account_id' => $page->id,
            'account_name' => $page->name,
            'access_token' => $page->accessToken,
            'refresh_token' => null,
            'token_expires_at' => null,
        ];
    }

    private function buildInstagramAccountResult(MetaPageAccount $page): array
    {
        $response = $this->request('GET', "/{$page->id}", [
            'fields' => 'instagram_business_account',
            'access_token' => $page->accessToken,
        ]);

        $igAccountId = $response->json('instagram_business_account.id');

        if (! $igAccountId) {
            throw new SocialPublishingException("The Facebook Page \"{$page->name}\" has no linked Instagram Business account. Link one in Meta Business Suite, then reconnect.");
        }

        $igDetails = $this->request('GET', "/{$igAccountId}", [
            'fields' => 'username',
            'access_token' => $page->accessToken,
        ]);

        return [
            'platform' => 'instagram',
            'external_account_id' => (string) $igAccountId,
            'account_name' => '@'.$igDetails->json('username', $page->name),
            // Instagram publishing is authenticated with the linked Page's
            // access token - there is no separate Instagram-specific token.
            'access_token' => $page->accessToken,
            'refresh_token' => null,
            'token_expires_at' => null,
        ];
    }

    // ── Publishing internals ─────────────────────────────────────────

    private function publishToFacebook(SocialAccount $account, string $caption, ?string $imagePath): array
    {
        $endpoint = $imagePath ? "/{$account->external_account_id}/photos" : "/{$account->external_account_id}/feed";

        $params = $imagePath
            ? ['url' => $this->publicUrlFor($imagePath), 'caption' => $caption]
            : ['message' => $caption];

        $response = $this->request('POST', $endpoint, array_merge($params, [
            'access_token' => $account->access_token,
        ]));

        $postId = $response->json('post_id') ?? $response->json('id');

        return [
            'external_post_id' => (string) $postId,
            'external_post_url' => "https://www.facebook.com/{$postId}",
        ];
    }

    private function publishToInstagram(SocialAccount $account, string $caption, ?string $imagePath): array
    {
        if (! $imagePath) {
            throw new SocialPublishingException('Instagram requires an image - the Instagram Graph API does not support text-only posts.');
        }

        $container = $this->request('POST', "/{$account->external_account_id}/media", [
            'image_url' => $this->publicUrlFor($imagePath),
            'caption' => $caption,
            'access_token' => $account->access_token,
        ]);

        $published = $this->request('POST', "/{$account->external_account_id}/media_publish", [
            'creation_id' => $container->json('id'),
            'access_token' => $account->access_token,
        ]);

        $postId = $published->json('id');

        return [
            'external_post_id' => (string) $postId,
            // Best-effort - the Graph API does not return a canonical
            // permalink from media_publish itself.
            'external_post_url' => "https://www.instagram.com/p/{$postId}",
        ];
    }

    private function publicUrlFor(string $imagePath): string
    {
        return Storage::disk('public')->url($imagePath);
    }

    // ── HTTP plumbing ─────────────────────────────────────────────────

    private function request(string $method, string $path, array $params = []): Response
    {
        $url = self::GRAPH_BASE_URL.'/'.$this->graphVersion().$path;
        $maxAttempts = 2;
        $lastResponse = null;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                $lastResponse = $method === 'GET'
                    ? Http::timeout($this->config['timeout'])->get($url, $params)
                    : Http::timeout($this->config['timeout'])->asForm()->post($url, $params);
            } catch (ConnectionException $e) {
                if ($attempt < $maxAttempts) {
                    $this->waitBeforeRetry();

                    continue;
                }

                throw new SocialPublishingException("Meta Graph API request failed: {$e->getMessage()}", previous: $e);
            }

            if ($lastResponse->successful()) {
                return $lastResponse;
            }

            if ($attempt < $maxAttempts && $this->isRetryable($lastResponse)) {
                $this->waitBeforeRetry();

                continue;
            }

            break;
        }

        throw new SocialPublishingException($this->formatGraphError($lastResponse));
    }

    /**
     * Meta's documented transient/rate-limit error codes (1: unknown/transient,
     * 2: service temporarily unavailable, 4/17/32: various rate-limit codes),
     * plus any 5xx.
     */
    private function isRetryable(Response $response): bool
    {
        $code = $response->json('error.code');

        return $response->status() >= 500 || in_array($code, [1, 2, 4, 17, 32], true);
    }

    private function formatGraphError(Response $response): string
    {
        $message = $response->json('error.message');

        return $message
            ? "Meta Graph API error: {$message}"
            : "Meta Graph API request failed with HTTP {$response->status()}: {$response->body()}";
    }

    private function waitBeforeRetry(): void
    {
        if (! app()->environment('testing')) {
            sleep(2);
        }
    }

    private function graphVersion(): string
    {
        return $this->config['graph_version'] ?? 'v21.0';
    }

    private function scopesFor(string $platform): string
    {
        return $platform === 'instagram'
            ? 'instagram_basic,instagram_content_publish,pages_show_list,pages_read_engagement,business_management'
            : 'pages_show_list,pages_read_engagement,pages_manage_posts';
    }

    private function assertConfigured(): void
    {
        if (empty($this->config['client_id']) || empty($this->config['client_secret'])) {
            throw new ConfigurationException('Meta integration is not configured. Set META_APP_ID and META_APP_SECRET in .env - see docs/social-publishing.md.');
        }
    }
}

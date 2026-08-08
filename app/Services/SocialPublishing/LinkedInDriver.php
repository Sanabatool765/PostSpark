<?php

namespace App\Services\SocialPublishing;

use App\Contracts\PublishProviderInterface;
use App\Exceptions\ConfigurationException;
use App\Exceptions\SocialPublishingException;
use App\Models\SocialAccount;
use App\Services\SocialPublishing\DTOs\LinkedInProfile;
use App\Services\SocialPublishing\DTOs\LinkedInTokenResult;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * Real LinkedIn API integration - connects the user's own personal profile
 * and posts via the UGC Posts API.
 *
 * Known, deliberate scope limits (see docs/social-publishing.md for detail):
 * - Connects the member's personal profile only. Posting as an Organization
 *   (company) Page needs r_organization_social/w_organization_social scopes
 *   and a page-selection step, which - like MetaGraphDriver's Page selection -
 *   is out of scope for this interface's one-account-per-callback shape.
 * - Refresh tokens only arrive from LinkedIn if this app has been approved
 *   for the "Programmatic Refresh Tokens" product. Without that approval,
 *   access tokens simply expire after ~60 days and the user must reconnect.
 */
class LinkedInDriver implements PublishProviderInterface
{
    private const AUTH_BASE_URL = 'https://www.linkedin.com/oauth/v2';

    private const API_BASE_URL = 'https://api.linkedin.com/v2';

    private const SCOPES = 'openid profile w_member_social';

    public function __construct(private array $config)
    {
    }

    public function getAuthorizationUrl(string $redirectUri, string $state): string
    {
        $this->assertConfigured();

        return self::AUTH_BASE_URL.'/authorization?'.http_build_query([
            'response_type' => 'code',
            'client_id' => $this->config['client_id'],
            'redirect_uri' => $redirectUri,
            'state' => $state,
            'scope' => self::SCOPES,
        ]);
    }

    public function handleCallback(string $code, string $redirectUri): array
    {
        $this->assertConfigured();

        $token = $this->exchangeCodeForToken($code, $redirectUri);
        $profile = $this->fetchProfile($token->accessToken);

        // A single-element list - LinkedIn's callback only ever resolves one
        // identity - but PublishProviderInterface::handleCallback() always
        // returns a list, since Meta's callback can resolve several at once.
        return [[
            'platform' => 'linkedin',
            'external_account_id' => $profile->memberId,
            'account_name' => $profile->name,
            'access_token' => $token->accessToken,
            'refresh_token' => $token->refreshToken,
            'token_expires_at' => $token->expiresAt,
        ]];
    }

    public function publish(SocialAccount $account, string $caption, ?string $imagePath = null): array
    {
        $this->assertConfigured();

        $authorUrn = "urn:li:person:{$account->external_account_id}";

        $media = $imagePath
            ? [$this->uploadImage($account, $imagePath)]
            : [];

        $body = [
            'author' => $authorUrn,
            'lifecycleState' => 'PUBLISHED',
            'specificContent' => [
                'com.linkedin.ugc.ShareContent' => [
                    'shareCommentary' => ['text' => $caption],
                    'shareMediaCategory' => $imagePath ? 'IMAGE' : 'NONE',
                    'media' => $media,
                ],
            ],
            'visibility' => [
                'com.linkedin.ugc.MemberNetworkVisibility' => 'PUBLIC',
            ],
        ];

        $response = $this->request('POST', '/ugcPosts', $account->access_token, $body);

        // LinkedIn returns the new post's URN in the x-restli-id response
        // header, not the JSON body.
        $postUrn = $response->header('x-restli-id') ?: $response->json('id');

        return [
            'external_post_id' => (string) $postUrn,
            'external_post_url' => $postUrn ? 'https://www.linkedin.com/feed/update/'.$postUrn : null,
        ];
    }

    /**
     * Not part of PublishProviderInterface - available for a future scheduled
     * job. Only produces a usable result if this app has LinkedIn's
     * "Programmatic Refresh Tokens" product approved; otherwise LinkedIn
     * simply doesn't issue refresh_token in the first place (see
     * LinkedInTokenResult) and this has nothing to refresh.
     */
    public function refreshAccessToken(string $refreshToken): LinkedInTokenResult
    {
        $this->assertConfigured();

        $response = $this->request('POST', '/accessToken', null, [
            'grant_type' => 'refresh_token',
            'refresh_token' => $refreshToken,
            'client_id' => $this->config['client_id'],
            'client_secret' => $this->config['client_secret'],
        ], asForm: true, baseUrl: self::AUTH_BASE_URL);

        return LinkedInTokenResult::fromTokenResponse($response->json());
    }

    // ── OAuth internals ──────────────────────────────────────────────

    private function exchangeCodeForToken(string $code, string $redirectUri): LinkedInTokenResult
    {
        $response = $this->request('POST', '/accessToken', null, [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $redirectUri,
            'client_id' => $this->config['client_id'],
            'client_secret' => $this->config['client_secret'],
        ], asForm: true, baseUrl: self::AUTH_BASE_URL);

        return LinkedInTokenResult::fromTokenResponse($response->json());
    }

    private function fetchProfile(string $accessToken): LinkedInProfile
    {
        $response = $this->request('GET', '/userinfo', $accessToken);

        return LinkedInProfile::fromUserinfoResponse($response->json());
    }

    // ── Publishing internals ─────────────────────────────────────────

    /**
     * LinkedIn's UGC API takes an uploaded asset URN, not a URL - unlike
     * Meta, the actual image bytes have to be sent to LinkedIn directly.
     * This is a real three-step flow: register the upload (get a one-time
     * upload URL + asset URN), PUT the raw bytes to that URL, then reference
     * the asset URN in the post body.
     */
    private function uploadImage(SocialAccount $account, string $imagePath): array
    {
        $authorUrn = "urn:li:person:{$account->external_account_id}";

        $register = $this->request('POST', '/assets?action=registerUpload', $account->access_token, [
            'registerUploadRequest' => [
                'recipes' => ['urn:li:digitalmediaRecipe:feedshare-image'],
                'owner' => $authorUrn,
                'serviceRelationships' => [[
                    'relationshipType' => 'OWNER',
                    'identifier' => 'urn:li:userGeneratedContent',
                ]],
            ],
        ]);

        // The upload-mechanism key itself contains literal dots
        // ("com.linkedin.digitalmedia.uploading.MediaUploadHttpRequest"),
        // which Laravel's dot-notation json()/data_get() would misinterpret
        // as nesting - pull it out as a plain array access instead.
        $uploadMechanism = $register->json('value.uploadMechanism', []);
        $uploadUrl = $uploadMechanism['com.linkedin.digitalmedia.uploading.MediaUploadHttpRequest']['uploadUrl'] ?? null;
        $assetUrn = $register->json('value.asset');

        if (! $uploadUrl || ! $assetUrn) {
            throw new SocialPublishingException('LinkedIn did not return an upload URL for the image.');
        }

        $bytes = Storage::disk('public')->get($imagePath);

        if ($bytes === null) {
            throw new SocialPublishingException("Generated image not found on disk: {$imagePath}");
        }

        try {
            $uploadResponse = Http::timeout($this->config['timeout'])
                ->withToken($account->access_token)
                ->withBody($bytes, 'application/octet-stream')
                ->put($uploadUrl);
        } catch (ConnectionException $e) {
            throw new SocialPublishingException("LinkedIn image upload failed: {$e->getMessage()}", previous: $e);
        }

        if (! $uploadResponse->successful()) {
            throw new SocialPublishingException("LinkedIn image upload failed with HTTP {$uploadResponse->status()}.");
        }

        return [
            'status' => 'READY',
            'media' => $assetUrn,
        ];
    }

    // ── HTTP plumbing ─────────────────────────────────────────────────

    private function request(string $method, string $path, ?string $accessToken, array $body = [], bool $asForm = false, ?string $baseUrl = null): Response
    {
        $url = ($baseUrl ?? self::API_BASE_URL).$path;
        $maxAttempts = 2;
        $lastResponse = null;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                $request = Http::timeout($this->config['timeout']);

                if ($accessToken) {
                    $request = $request->withToken($accessToken);
                }

                if (! $asForm) {
                    $request = $request->withHeaders([
                        'X-Restli-Protocol-Version' => '2.0.0',
                    ]);
                }

                $lastResponse = match (true) {
                    $method === 'GET' => $request->get($url, $body),
                    $asForm => $request->asForm()->post($url, $body),
                    default => $request->post($url, $body),
                };
            } catch (ConnectionException $e) {
                if ($attempt < $maxAttempts) {
                    $this->waitBeforeRetry();

                    continue;
                }

                throw new SocialPublishingException("LinkedIn API request failed: {$e->getMessage()}", previous: $e);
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

        throw new SocialPublishingException($this->formatApiError($lastResponse));
    }

    private function isRetryable(Response $response): bool
    {
        return $response->status() >= 500 || $response->status() === 429;
    }

    private function formatApiError(Response $response): string
    {
        $message = $response->json('message');

        return $message
            ? "LinkedIn API error: {$message}"
            : "LinkedIn API request failed with HTTP {$response->status()}: {$response->body()}";
    }

    private function waitBeforeRetry(): void
    {
        if (! app()->environment('testing')) {
            sleep(2);
        }
    }

    private function assertConfigured(): void
    {
        if (empty($this->config['client_id']) || empty($this->config['client_secret'])) {
            throw new ConfigurationException('LinkedIn integration is not configured. Set LINKEDIN_CLIENT_ID and LINKEDIN_CLIENT_SECRET in .env - see docs/social-publishing.md.');
        }
    }
}

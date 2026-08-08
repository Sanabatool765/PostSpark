<?php

namespace App\Services\SocialPublishing;

use App\Contracts\PublishProviderInterface;
use App\Exceptions\ConfigurationException;
use App\Exceptions\SocialPublishingException;
use App\Models\SocialAccount;
use App\Services\SocialPublishing\DTOs\TwitterTokenResult;
use App\Services\SocialPublishing\DTOs\TwitterUser;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * Real X (Twitter) API v2 integration.
 *
 * Two things make this driver's internals meaningfully different from Meta's
 * and LinkedIn's - both documented in detail in docs/social-publishing.md:
 *
 * - X's OAuth 2.0 *requires* PKCE (a code_verifier/code_challenge pair), not
 *   just supports it. PublishProviderInterface has no slot to pass a verifier
 *   between getAuthorizationUrl() and handleCallback() (two separate HTTP
 *   requests, the user's browser round-tripping to X in between) - so this
 *   driver stores the verifier in the Laravel session itself, the same place
 *   SocialAccountController already stores the OAuth `state` value. This is
 *   deliberately encapsulated here rather than pushed up into the interface
 *   or the controller, matching how MetaGraphDriver/LinkedInDriver keep their
 *   own provider-specific mechanics internal to the driver.
 * - Media upload uses X's older v1.1 endpoint (v2 has no native upload of its
 *   own yet) - this specific corner of X's API has changed more than once in
 *   recent years, more than Meta's or LinkedIn's equivalent has. Verify
 *   against X's current developer docs before relying on this in production.
 */
class TwitterDriver implements PublishProviderInterface
{
    private const AUTH_BASE_URL = 'https://twitter.com/i/oauth2/authorize';

    private const API_BASE_URL = 'https://api.twitter.com/2';

    private const UPLOAD_URL = 'https://upload.twitter.com/1.1/media/upload.json';

    private const SCOPES = 'tweet.read tweet.write users.read offline.access';

    private const MAX_TWEET_LENGTH = 280;

    private const SESSION_KEY = 'twitter_oauth_code_verifier';

    public function __construct(private array $config)
    {
    }

    public function getAuthorizationUrl(string $redirectUri, string $state): string
    {
        $this->assertConfigured();

        $verifier = $this->generateCodeVerifier();
        session([self::SESSION_KEY => $verifier]);

        return self::AUTH_BASE_URL.'?'.http_build_query([
            'response_type' => 'code',
            'client_id' => $this->config['client_id'],
            'redirect_uri' => $redirectUri,
            'scope' => self::SCOPES,
            'state' => $state,
            'code_challenge' => $this->challengeFor($verifier),
            'code_challenge_method' => 'S256',
        ]);
    }

    public function handleCallback(string $code, string $redirectUri): array
    {
        $this->assertConfigured();

        $verifier = session()->pull(self::SESSION_KEY);

        if (! $verifier) {
            throw new SocialPublishingException('The X connection request expired or was started in a different session. Please try connecting again.');
        }

        $token = $this->exchangeCodeForToken($code, $redirectUri, $verifier);
        $user = $this->fetchUser($token->accessToken);

        // A single-element list - X's callback only ever resolves one
        // identity - but PublishProviderInterface::handleCallback() always
        // returns a list, since Meta's callback can resolve several at once.
        return [[
            'platform' => 'x',
            'external_account_id' => $user->id,
            'account_name' => '@'.$user->username,
            'access_token' => $token->accessToken,
            'refresh_token' => $token->refreshToken,
            'token_expires_at' => $token->expiresAt,
        ]];
    }

    public function publish(SocialAccount $account, string $caption, ?string $imagePath = null): array
    {
        $this->assertConfigured();
        $this->validateCaption($caption);

        $body = ['text' => $caption];

        if ($imagePath) {
            $body['media'] = ['media_ids' => [$this->uploadMedia($account, $imagePath)]];
        }

        $response = $this->request('POST', '/tweets', $account->access_token, $body);

        $tweetId = $response->json('data.id');
        $username = ltrim($account->account_name, '@');

        return [
            'external_post_id' => (string) $tweetId,
            'external_post_url' => "https://x.com/{$username}/status/{$tweetId}",
        ];
    }

    /**
     * Not part of PublishProviderInterface - available for a future scheduled
     * job. Unlike LinkedIn, X issues a refresh_token by default whenever
     * offline.access was granted, with no separate app-approval gate.
     */
    public function refreshAccessToken(string $refreshToken): TwitterTokenResult
    {
        $this->assertConfigured();

        $response = $this->request('POST', '/oauth2/token', null, [
            'grant_type' => 'refresh_token',
            'refresh_token' => $refreshToken,
            'client_id' => $this->config['client_id'],
        ], asForm: true, baseUrl: 'https://api.twitter.com');

        return TwitterTokenResult::fromTokenResponse($response->json());
    }

    // ── OAuth internals ──────────────────────────────────────────────

    private function exchangeCodeForToken(string $code, string $redirectUri, string $verifier): TwitterTokenResult
    {
        $response = $this->request('POST', '/oauth2/token', null, [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $redirectUri,
            'code_verifier' => $verifier,
            'client_id' => $this->config['client_id'],
        ], asForm: true, baseUrl: 'https://api.twitter.com', basicAuth: true);

        return TwitterTokenResult::fromTokenResponse($response->json());
    }

    private function fetchUser(string $accessToken): TwitterUser
    {
        $response = $this->request('GET', '/users/me', $accessToken);

        return TwitterUser::fromApiResponse($response->json());
    }

    private function generateCodeVerifier(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }

    private function challengeFor(string $verifier): string
    {
        return rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
    }

    // ── Publishing internals ─────────────────────────────────────────

    private function validateCaption(string $caption): void
    {
        if (mb_strlen($caption) > self::MAX_TWEET_LENGTH) {
            throw new SocialPublishingException(
                'Post text is '.mb_strlen($caption)." characters, which exceeds X's ".self::MAX_TWEET_LENGTH.'-character limit.'
            );
        }
    }

    private function uploadMedia(SocialAccount $account, string $imagePath): string
    {
        $bytes = Storage::disk('public')->get($imagePath);

        if ($bytes === null) {
            throw new SocialPublishingException("Generated image not found on disk: {$imagePath}");
        }

        try {
            $response = Http::timeout($this->config['timeout'])
                ->withToken($account->access_token)
                ->attach('media', $bytes, basename($imagePath))
                ->post(self::UPLOAD_URL);
        } catch (ConnectionException $e) {
            throw new SocialPublishingException("X media upload failed: {$e->getMessage()}", previous: $e);
        }

        if (! $response->successful()) {
            throw new SocialPublishingException("X media upload failed with HTTP {$response->status()}: {$response->body()}");
        }

        $mediaId = $response->json('media_id_string');

        if (! $mediaId) {
            throw new SocialPublishingException('X did not return a media ID for the uploaded image.');
        }

        return $mediaId;
    }

    // ── HTTP plumbing ─────────────────────────────────────────────────

    private function request(string $method, string $path, ?string $accessToken, array $body = [], bool $asForm = false, ?string $baseUrl = null, bool $basicAuth = false): Response
    {
        $url = ($baseUrl ?? self::API_BASE_URL).$path;
        $maxAttempts = 2;
        $lastResponse = null;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                $request = Http::timeout($this->config['timeout']);

                if ($accessToken) {
                    $request = $request->withToken($accessToken);
                } elseif ($basicAuth) {
                    $request = $request->withBasicAuth($this->config['client_id'], $this->config['client_secret']);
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

                throw new SocialPublishingException("X API request failed: {$e->getMessage()}", previous: $e);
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
        $message = $response->json('errors.0.message') ?? $response->json('detail') ?? $response->json('title');

        return $message
            ? "X API error: {$message}"
            : "X API request failed with HTTP {$response->status()}: {$response->body()}";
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
            throw new ConfigurationException('X integration is not configured. Set X_CLIENT_ID and X_CLIENT_SECRET in .env - see docs/social-publishing.md.');
        }
    }
}

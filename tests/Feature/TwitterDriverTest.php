<?php

use App\Exceptions\ConfigurationException;
use App\Exceptions\SocialPublishingException;
use App\Models\SocialAccount;
use App\Services\SocialPublishing\TwitterDriver;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

function twitterConfig(): array
{
    return [
        'client_id' => 'test-client-id',
        'client_secret' => 'test-client-secret',
        'timeout' => 10,
    ];
}

// ── Configuration ────────────────────────────────────────────────────────

test('throws ConfigurationException when app credentials are missing', function () {
    $driver = new TwitterDriver(['client_id' => null, 'client_secret' => null, 'timeout' => 10]);

    expect(fn () => $driver->getAuthorizationUrl('https://app.test/callback', 'state'))
        ->toThrow(ConfigurationException::class);
});

// ── Authorization URL / PKCE ──────────────────────────────────────────────

test('builds an authorization URL with a PKCE code_challenge and required scopes', function () {
    $driver = new TwitterDriver(twitterConfig());

    $url = $driver->getAuthorizationUrl('https://app.test/callback', 'the-state');

    expect($url)->toContain('https://twitter.com/i/oauth2/authorize');
    expect($url)->toContain('code_challenge_method=S256');
    expect($url)->toContain('code_challenge=');
    expect($url)->toContain('offline.access');
    expect($url)->toContain('state=the-state');
});

test('stores the PKCE code_verifier in the session for handleCallback to retrieve', function () {
    $driver = new TwitterDriver(twitterConfig());

    $driver->getAuthorizationUrl('https://app.test/callback', 'state');

    expect(session('twitter_oauth_code_verifier'))->not->toBeNull();
});

test('each call generates a different code_verifier', function () {
    $driver = new TwitterDriver(twitterConfig());

    $driver->getAuthorizationUrl('https://app.test/callback', 'state');
    $first = session('twitter_oauth_code_verifier');

    $driver->getAuthorizationUrl('https://app.test/callback', 'state');
    $second = session('twitter_oauth_code_verifier');

    expect($first)->not->toBe($second);
});

// ── Callback / account connection ───────────────────────────────────────

test('handleCallback throws a clear error when no code_verifier is in the session', function () {
    $driver = new TwitterDriver(twitterConfig());

    expect(fn () => $driver->handleCallback('auth-code', 'https://app.test/callback'))
        ->toThrow(SocialPublishingException::class, 'expired or was started in a different session');
});

test('handleCallback exchanges the code (with the stashed verifier) and connects the account', function () {
    session(['twitter_oauth_code_verifier' => 'stashed-verifier']);

    Http::fake([
        '*/oauth2/token' => Http::response([
            'access_token' => 'a-twitter-token',
            'refresh_token' => 'a-twitter-refresh-token',
            'expires_in' => 7200,
        ]),
        '*/users/me' => Http::response(['data' => ['id' => 'user-999', 'username' => 'postspark_demo', 'name' => 'PostSpark Demo']]),
    ]);

    $driver = new TwitterDriver(twitterConfig());
    $result = $driver->handleCallback('auth-code', 'https://app.test/callback');

    // A single-item list - X's callback only ever resolves one identity -
    // but the contract always returns a list (Meta's can resolve several
    // from one callback).
    expect($result)->toHaveCount(1);
    expect($result[0]['platform'])->toBe('x');
    expect($result[0]['external_account_id'])->toBe('user-999');
    expect($result[0]['account_name'])->toBe('@postspark_demo');
    expect($result[0]['access_token'])->toBe('a-twitter-token');
    expect($result[0]['refresh_token'])->toBe('a-twitter-refresh-token');

    Http::assertSent(fn ($request) => str_contains($request->url(), '/oauth2/token')
        && $request['code_verifier'] === 'stashed-verifier');
});

test('handleCallback consumes the verifier from the session so it cannot be reused', function () {
    session(['twitter_oauth_code_verifier' => 'stashed-verifier']);

    Http::fake([
        '*/oauth2/token' => Http::response(['access_token' => 'a-token', 'expires_in' => 7200]),
        '*/users/me' => Http::response(['data' => ['id' => '1', 'username' => 'u', 'name' => 'U']]),
    ]);

    $driver = new TwitterDriver(twitterConfig());
    $driver->handleCallback('auth-code', 'https://app.test/callback');

    expect(session('twitter_oauth_code_verifier'))->toBeNull();
});

// ── Publishing: validation ───────────────────────────────────────────────

test('rejects a caption over 280 characters before making any HTTP call', function () {
    Http::fake();

    $driver = new TwitterDriver(twitterConfig());
    $account = new SocialAccount(['platform' => 'x', 'external_account_id' => 'user-999', 'account_name' => '@postspark_demo', 'access_token' => 'a-token']);

    $tooLong = str_repeat('a', 281);

    expect(fn () => $driver->publish($account, $tooLong))
        ->toThrow(SocialPublishingException::class, "exceeds X's 280-character limit");

    Http::assertNothingSent();
});

// ── Publishing: text-only ────────────────────────────────────────────────

test('publishes a text-only tweet', function () {
    Http::fake([
        '*/tweets' => Http::response(['data' => ['id' => 'tweet-123', 'text' => 'Hello from PostSpark']]),
    ]);

    $driver = new TwitterDriver(twitterConfig());
    $account = new SocialAccount(['platform' => 'x', 'external_account_id' => 'user-999', 'account_name' => '@postspark_demo', 'access_token' => 'a-token']);

    $result = $driver->publish($account, 'Hello from PostSpark');

    expect($result['external_post_id'])->toBe('tweet-123');
    expect($result['external_post_url'])->toBe('https://x.com/postspark_demo/status/tweet-123');

    Http::assertSent(fn ($request) => str_contains($request->url(), '/tweets')
        && $request['text'] === 'Hello from PostSpark'
        && ! isset($request['media']));
});

// ── Publishing: with image ───────────────────────────────────────────────

test('publishing with an image uploads media first, then tweets referencing the media id', function () {
    Storage::fake('public');
    Storage::disk('public')->put('generated-images/test.jpg', 'fake-image-bytes');

    Http::fake([
        'upload.twitter.com/*' => Http::response(['media_id_string' => 'media-abc']),
        '*/tweets' => Http::response(['data' => ['id' => 'tweet-456']]),
    ]);

    $driver = new TwitterDriver(twitterConfig());
    $account = new SocialAccount(['platform' => 'x', 'external_account_id' => 'user-999', 'account_name' => '@postspark_demo', 'access_token' => 'a-token']);

    $result = $driver->publish($account, 'A nice photo', 'generated-images/test.jpg');

    expect($result['external_post_id'])->toBe('tweet-456');

    Http::assertSent(fn ($request) => str_contains($request->url(), 'upload.twitter.com'));

    Http::assertSent(fn ($request) => str_contains($request->url(), '/tweets')
        && $request['media']['media_ids'][0] === 'media-abc');
});

test('throws a clear error when X does not return a media id', function () {
    Storage::fake('public');
    Storage::disk('public')->put('generated-images/test.jpg', 'fake-image-bytes');

    Http::fake(['upload.twitter.com/*' => Http::response([])]);

    $driver = new TwitterDriver(twitterConfig());
    $account = new SocialAccount(['platform' => 'x', 'external_account_id' => 'user-999', 'account_name' => '@postspark_demo', 'access_token' => 'a-token']);

    expect(fn () => $driver->publish($account, 'test', 'generated-images/test.jpg'))
        ->toThrow(SocialPublishingException::class, 'did not return a media ID');
});

// ── Error handling & retry ──────────────────────────────────────────────

test('surfaces X\'s errors-array error message on failure', function () {
    Http::fake(['*/tweets' => Http::response(['errors' => [['message' => 'Duplicate content is not allowed.']]], 403)]);

    $driver = new TwitterDriver(twitterConfig());
    $account = new SocialAccount(['platform' => 'x', 'external_account_id' => 'user-999', 'account_name' => '@postspark_demo', 'access_token' => 'a-token']);

    expect(fn () => $driver->publish($account, 'test'))
        ->toThrow(SocialPublishingException::class, 'Duplicate content is not allowed.');
});

test('surfaces X\'s RFC7807-style detail error message on failure', function () {
    Http::fake(['*/tweets' => Http::response(['title' => 'Unauthorized', 'detail' => 'Unauthorized'], 401)]);

    $driver = new TwitterDriver(twitterConfig());
    $account = new SocialAccount(['platform' => 'x', 'external_account_id' => 'user-999', 'account_name' => '@postspark_demo', 'access_token' => 'bad-token']);

    expect(fn () => $driver->publish($account, 'test'))
        ->toThrow(SocialPublishingException::class, 'Unauthorized');
});

test('retries once on a 429 rate-limit and succeeds on the second attempt', function () {
    Http::fake([
        '*/tweets' => Http::sequence()
            ->push(['errors' => [['message' => 'Too Many Requests']]], 429)
            ->push(['data' => ['id' => 'tweet-1']]),
    ]);

    $driver = new TwitterDriver(twitterConfig());
    $account = new SocialAccount(['platform' => 'x', 'external_account_id' => 'user-999', 'account_name' => '@postspark_demo', 'access_token' => 'a-token']);

    $result = $driver->publish($account, 'test');

    expect($result['external_post_id'])->toBe('tweet-1');
});

test('does not retry a non-transient error - fails immediately', function () {
    Http::fake(['*/tweets' => Http::response(['errors' => [['message' => 'Invalid request']]], 400)]);

    $driver = new TwitterDriver(twitterConfig());
    $account = new SocialAccount(['platform' => 'x', 'external_account_id' => 'user-999', 'account_name' => '@postspark_demo', 'access_token' => 'a-token']);

    expect(fn () => $driver->publish($account, 'test'))->toThrow(SocialPublishingException::class);

    Http::assertSentCount(1);
});

// ── PublishManager integration ───────────────────────────────────────────

test('PublishManager still resolves x to TwitterDriver', function () {
    $manager = app(\App\Services\SocialPublishing\PublishManager::class);

    expect($manager->driver('x'))->toBeInstanceOf(TwitterDriver::class);
});

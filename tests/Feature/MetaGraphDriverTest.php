<?php

use App\Exceptions\ConfigurationException;
use App\Exceptions\SocialPublishingException;
use App\Models\SocialAccount;
use App\Services\SocialPublishing\MetaGraphDriver;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

function metaConfig(): array
{
    return [
        'client_id' => 'test-app-id',
        'client_secret' => 'test-app-secret',
        'graph_version' => 'v21.0',
        'timeout' => 10,
    ];
}

function fakeMetaGraphResponses(array $overrides = []): void
{
    Http::fake(function ($request) use ($overrides) {
        $url = $request->url();

        foreach ($overrides as $matcher => $response) {
            if (str_contains($url, $matcher)) {
                return $response;
            }
        }

        if (str_contains($url, '/oauth/access_token') && str_contains($url, 'grant_type=fb_exchange_token')) {
            return Http::response(['access_token' => 'long-lived-user-token', 'expires_in' => 5184000]);
        }

        if (str_contains($url, '/oauth/access_token')) {
            return Http::response(['access_token' => 'short-lived-user-token', 'expires_in' => 3600]);
        }

        if (str_contains($url, '/me/accounts')) {
            return Http::response(['data' => [
                ['id' => 'page-123', 'name' => 'My Test Page', 'access_token' => 'page-token-abc'],
            ]]);
        }

        return Http::response(['error' => ['message' => 'Unhandled fake endpoint: '.$url]], 404);
    });
}

// ── Configuration ────────────────────────────────────────────────────────

test('throws ConfigurationException when app credentials are missing', function () {
    $driver = new MetaGraphDriver(['client_id' => null, 'client_secret' => null, 'graph_version' => 'v21.0', 'timeout' => 10], 'facebook');

    expect(fn () => $driver->getAuthorizationUrl('https://app.test/callback', 'state'))
        ->toThrow(ConfigurationException::class);
});

test('ConfigurationException is a SocialPublishingException, so existing catch blocks still work', function () {
    expect(new ConfigurationException('x'))->toBeInstanceOf(SocialPublishingException::class);
});

// ── Authorization URL ────────────────────────────────────────────────────

test('builds a Facebook authorization URL with Page-management scopes', function () {
    $driver = new MetaGraphDriver(metaConfig(), 'facebook');

    $url = $driver->getAuthorizationUrl('https://app.test/callback', 'the-state');

    expect($url)->toContain('https://www.facebook.com/v21.0/dialog/oauth');
    expect($url)->toContain('client_id=test-app-id');
    expect($url)->toContain('state=the-state');
    expect($url)->toContain('pages_manage_posts');
    expect($url)->not->toContain('instagram_content_publish');
});

test('builds an Instagram authorization URL with Instagram-specific scopes', function () {
    $driver = new MetaGraphDriver(metaConfig(), 'instagram');

    $url = $driver->getAuthorizationUrl('https://app.test/callback', 'the-state');

    expect($url)->toContain('instagram_content_publish');
    expect($url)->toContain('instagram_basic');
});

// ── Callback / account connection ───────────────────────────────────────

test('handleCallback connects the first available Facebook Page', function () {
    fakeMetaGraphResponses();

    $driver = new MetaGraphDriver(metaConfig(), 'facebook');
    $result = $driver->handleCallback('auth-code', 'https://app.test/callback');

    expect($result['platform'])->toBe('facebook');
    expect($result['external_account_id'])->toBe('page-123');
    expect($result['account_name'])->toBe('My Test Page');
    expect($result['access_token'])->toBe('page-token-abc');
    expect($result['refresh_token'])->toBeNull();
});

test('handleCallback throws when the account manages no Facebook Pages', function () {
    fakeMetaGraphResponses(['/me/accounts' => Http::response(['data' => []])]);

    $driver = new MetaGraphDriver(metaConfig(), 'facebook');

    expect(fn () => $driver->handleCallback('auth-code', 'https://app.test/callback'))
        ->toThrow(SocialPublishingException::class);
});

test('handleCallback connects the Instagram Business account linked to the first Page', function () {
    fakeMetaGraphResponses([
        '/page-123?' => Http::response(['instagram_business_account' => ['id' => 'ig-456']]),
        '/ig-456?' => Http::response(['username' => 'my_test_page']),
    ]);

    $driver = new MetaGraphDriver(metaConfig(), 'instagram');
    $result = $driver->handleCallback('auth-code', 'https://app.test/callback');

    expect($result['platform'])->toBe('instagram');
    expect($result['external_account_id'])->toBe('ig-456');
    expect($result['account_name'])->toBe('@my_test_page');
    // Instagram publishing uses the linked Page's token, not a separate one.
    expect($result['access_token'])->toBe('page-token-abc');
});

test('handleCallback throws a clear error when the Page has no linked Instagram Business account', function () {
    fakeMetaGraphResponses([
        '/page-123?' => Http::response(['instagram_business_account' => null]),
    ]);

    $driver = new MetaGraphDriver(metaConfig(), 'instagram');

    expect(fn () => $driver->handleCallback('auth-code', 'https://app.test/callback'))
        ->toThrow(SocialPublishingException::class, 'no linked Instagram Business account');
});

// ── Publishing: Facebook ─────────────────────────────────────────────────

test('publishes a text-only post to the Facebook feed endpoint when no image is given', function () {
    Http::fake([
        '*/page-123/feed' => Http::response(['id' => 'page-123_987']),
    ]);

    $driver = new MetaGraphDriver(metaConfig(), 'facebook');
    $account = new SocialAccount(['platform' => 'facebook', 'external_account_id' => 'page-123', 'access_token' => 'page-token-abc']);

    $result = $driver->publish($account, 'Hello from PostSpark');

    expect($result['external_post_id'])->toBe('page-123_987');
    expect($result['external_post_url'])->toBe('https://www.facebook.com/page-123_987');

    Http::assertSent(fn ($request) => str_contains($request->url(), '/page-123/feed')
        && $request['message'] === 'Hello from PostSpark');
});

test('publishes to the Facebook photos endpoint with the image\'s public URL when an image is given', function () {
    Storage::fake('public');
    Storage::disk('public')->put('generated-images/test.jpg', 'fake-bytes');

    Http::fake([
        '*/page-123/photos' => Http::response(['id' => 'photo-1', 'post_id' => 'page-123_555']),
    ]);

    $driver = new MetaGraphDriver(metaConfig(), 'facebook');
    $account = new SocialAccount(['platform' => 'facebook', 'external_account_id' => 'page-123', 'access_token' => 'page-token-abc']);

    $result = $driver->publish($account, 'Check out this image', 'generated-images/test.jpg');

    expect($result['external_post_id'])->toBe('page-123_555'); // prefers post_id over id when both present

    Http::assertSent(fn ($request) => str_contains($request->url(), '/page-123/photos')
        && $request['caption'] === 'Check out this image'
        && str_contains($request['url'], 'generated-images/test.jpg'));
});

// ── Publishing: Instagram ────────────────────────────────────────────────

test('Instagram publish requires an image and throws a clear error otherwise', function () {
    $driver = new MetaGraphDriver(metaConfig(), 'instagram');
    $account = new SocialAccount(['platform' => 'instagram', 'external_account_id' => 'ig-456', 'access_token' => 'page-token-abc']);

    expect(fn () => $driver->publish($account, 'No image here'))
        ->toThrow(SocialPublishingException::class, 'requires an image');
});

test('Instagram publish creates a media container then publishes it', function () {
    Storage::fake('public');
    Storage::disk('public')->put('generated-images/test.jpg', 'fake-bytes');

    Http::fake([
        '*/ig-456/media' => Http::response(['id' => 'container-1']),
        '*/ig-456/media_publish' => Http::response(['id' => 'ig-post-1']),
    ]);

    $driver = new MetaGraphDriver(metaConfig(), 'instagram');
    $account = new SocialAccount(['platform' => 'instagram', 'external_account_id' => 'ig-456', 'access_token' => 'page-token-abc']);

    $result = $driver->publish($account, 'A nice photo', 'generated-images/test.jpg');

    expect($result['external_post_id'])->toBe('ig-post-1');

    Http::assertSent(fn ($request) => str_contains($request->url(), '/ig-456/media') && ! str_contains($request->url(), 'media_publish')
        && str_contains($request['image_url'], 'generated-images/test.jpg'));

    Http::assertSent(fn ($request) => str_contains($request->url(), '/ig-456/media_publish')
        && $request['creation_id'] === 'container-1');
});

// ── Error handling & retry ──────────────────────────────────────────────

test('surfaces the Graph API\'s own error message on failure', function () {
    Http::fake([
        '*/page-123/feed' => Http::response(['error' => ['message' => 'Invalid OAuth access token.', 'code' => 190]], 400),
    ]);

    $driver = new MetaGraphDriver(metaConfig(), 'facebook');
    $account = new SocialAccount(['platform' => 'facebook', 'external_account_id' => 'page-123', 'access_token' => 'bad-token']);

    expect(fn () => $driver->publish($account, 'test'))
        ->toThrow(SocialPublishingException::class, 'Invalid OAuth access token.');
});

test('retries once on a transient (rate-limit) error and succeeds on the second attempt', function () {
    Http::fake([
        '*/page-123/feed' => Http::sequence()
            ->push(['error' => ['message' => 'Rate limited', 'code' => 4]], 400)
            ->push(['id' => 'page-123_999']),
    ]);

    $driver = new MetaGraphDriver(metaConfig(), 'facebook');
    $account = new SocialAccount(['platform' => 'facebook', 'external_account_id' => 'page-123', 'access_token' => 'page-token-abc']);

    $result = $driver->publish($account, 'test');

    expect($result['external_post_id'])->toBe('page-123_999');
});

test('does not retry a non-transient error - fails immediately', function () {
    Http::fake([
        '*/page-123/feed' => Http::response(['error' => ['message' => 'Invalid parameter', 'code' => 100]], 400),
    ]);

    $driver = new MetaGraphDriver(metaConfig(), 'facebook');
    $account = new SocialAccount(['platform' => 'facebook', 'external_account_id' => 'page-123', 'access_token' => 'page-token-abc']);

    expect(fn () => $driver->publish($account, 'test'))->toThrow(SocialPublishingException::class);

    Http::assertSentCount(1);
});

// ── PublishManager integration ───────────────────────────────────────────

test('PublishManager still resolves facebook and instagram to MetaGraphDriver with the manager-owned platform selection intact', function () {
    $manager = app(\App\Services\SocialPublishing\PublishManager::class);

    expect($manager->driver('facebook'))->toBeInstanceOf(MetaGraphDriver::class);
    expect($manager->driver('instagram'))->toBeInstanceOf(MetaGraphDriver::class);
});

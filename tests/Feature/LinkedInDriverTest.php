<?php

use App\Exceptions\ConfigurationException;
use App\Exceptions\SocialPublishingException;
use App\Models\SocialAccount;
use App\Services\SocialPublishing\LinkedInDriver;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

function linkedInConfig(): array
{
    return [
        'client_id' => 'test-client-id',
        'client_secret' => 'test-client-secret',
        'timeout' => 10,
    ];
}

// ── Configuration ────────────────────────────────────────────────────────

test('throws ConfigurationException when app credentials are missing', function () {
    $driver = new LinkedInDriver(['client_id' => null, 'client_secret' => null, 'timeout' => 10]);

    expect(fn () => $driver->getAuthorizationUrl('https://app.test/callback', 'state'))
        ->toThrow(ConfigurationException::class);
});

// ── Authorization URL ────────────────────────────────────────────────────

test('builds an authorization URL with the required scopes', function () {
    $driver = new LinkedInDriver(linkedInConfig());

    $url = $driver->getAuthorizationUrl('https://app.test/callback', 'the-state');

    expect($url)->toContain('https://www.linkedin.com/oauth/v2/authorization');
    expect($url)->toContain('client_id=test-client-id');
    expect($url)->toContain('state=the-state');
    expect($url)->toContain('w_member_social');
});

// ── Callback / account connection ───────────────────────────────────────

test('handleCallback connects the member\'s profile via the OpenID Connect userinfo endpoint', function () {
    Http::fake([
        '*/oauth/v2/accessToken' => Http::response([
            'access_token' => 'a-linkedin-token',
            'expires_in' => 5184000,
        ]),
        '*/v2/userinfo' => Http::response([
            'sub' => 'member-abc123',
            'name' => 'Jane Marketer',
        ]),
    ]);

    $driver = new LinkedInDriver(linkedInConfig());
    $result = $driver->handleCallback('auth-code', 'https://app.test/callback');

    // A single-item list - LinkedIn's callback only ever resolves one
    // identity - but the contract always returns a list (Meta's can resolve
    // several from one callback).
    expect($result)->toHaveCount(1);
    expect($result[0]['platform'])->toBe('linkedin');
    expect($result[0]['external_account_id'])->toBe('member-abc123');
    expect($result[0]['account_name'])->toBe('Jane Marketer');
    expect($result[0]['access_token'])->toBe('a-linkedin-token');
    expect($result[0]['token_expires_at'])->not->toBeNull();
});

test('handleCallback captures a refresh_token when LinkedIn issues one', function () {
    Http::fake([
        '*/oauth/v2/accessToken' => Http::response([
            'access_token' => 'a-linkedin-token',
            'refresh_token' => 'a-refresh-token',
            'expires_in' => 5184000,
        ]),
        '*/v2/userinfo' => Http::response(['sub' => 'member-abc123', 'name' => 'Jane Marketer']),
    ]);

    $driver = new LinkedInDriver(linkedInConfig());
    $result = $driver->handleCallback('auth-code', 'https://app.test/callback');

    expect($result[0]['refresh_token'])->toBe('a-refresh-token');
});

test('handleCallback leaves refresh_token null when LinkedIn does not issue one (no Programmatic Refresh Tokens approval)', function () {
    Http::fake([
        '*/oauth/v2/accessToken' => Http::response(['access_token' => 'a-linkedin-token', 'expires_in' => 5184000]),
        '*/v2/userinfo' => Http::response(['sub' => 'member-abc123', 'name' => 'Jane Marketer']),
    ]);

    $driver = new LinkedInDriver(linkedInConfig());
    $result = $driver->handleCallback('auth-code', 'https://app.test/callback');

    expect($result[0]['refresh_token'])->toBeNull();
});

// ── Publishing: text-only ────────────────────────────────────────────────

test('publishes a text-only UGC post and reads the post id from the x-restli-id header', function () {
    Http::fake([
        '*/v2/ugcPosts' => Http::response([], 201, ['x-restli-id' => 'urn:li:share:12345']),
    ]);

    $driver = new LinkedInDriver(linkedInConfig());
    $account = new SocialAccount(['platform' => 'linkedin', 'external_account_id' => 'member-abc123', 'access_token' => 'a-linkedin-token']);

    $result = $driver->publish($account, 'Hello from PostSpark');

    expect($result['external_post_id'])->toBe('urn:li:share:12345');
    expect($result['external_post_url'])->toBe('https://www.linkedin.com/feed/update/urn:li:share:12345');

    Http::assertSent(function ($request) {
        $body = $request->data();

        return $request->url() === 'https://api.linkedin.com/v2/ugcPosts'
            && $body['author'] === 'urn:li:person:member-abc123'
            && $body['specificContent']['com.linkedin.ugc.ShareContent']['shareCommentary']['text'] === 'Hello from PostSpark'
            && $body['specificContent']['com.linkedin.ugc.ShareContent']['shareMediaCategory'] === 'NONE';
    });
});

// ── Publishing: with image (real upload flow) ────────────────────────────

test('publishing with an image registers an upload, PUTs the raw bytes, then references the asset in the post', function () {
    Storage::fake('public');
    Storage::disk('public')->put('generated-images/test.jpg', 'fake-image-bytes');

    Http::fake([
        '*/v2/assets?action=registerUpload' => Http::response([
            'value' => [
                'asset' => 'urn:li:digitalmediaAsset:abc123',
                'uploadMechanism' => [
                    'com.linkedin.digitalmedia.uploading.MediaUploadHttpRequest' => [
                        'uploadUrl' => 'https://upload.linkedin.test/put-here',
                    ],
                ],
            ],
        ]),
        'https://upload.linkedin.test/*' => Http::response([], 201),
        '*/v2/ugcPosts' => Http::response([], 201, ['x-restli-id' => 'urn:li:share:99999']),
    ]);

    $driver = new LinkedInDriver(linkedInConfig());
    $account = new SocialAccount(['platform' => 'linkedin', 'external_account_id' => 'member-abc123', 'access_token' => 'a-linkedin-token']);

    $result = $driver->publish($account, 'A nice photo', 'generated-images/test.jpg');

    expect($result['external_post_id'])->toBe('urn:li:share:99999');

    Http::assertSent(fn ($request) => str_contains($request->url(), 'registerUpload')
        && $request->data()['registerUploadRequest']['owner'] === 'urn:li:person:member-abc123');

    Http::assertSent(fn ($request) => $request->url() === 'https://upload.linkedin.test/put-here'
        && $request->body() === 'fake-image-bytes');

    Http::assertSent(function ($request) {
        if ($request->url() !== 'https://api.linkedin.com/v2/ugcPosts') {
            return false;
        }
        $content = $request->data()['specificContent']['com.linkedin.ugc.ShareContent'];

        return $content['shareMediaCategory'] === 'IMAGE'
            && $content['media'][0]['media'] === 'urn:li:digitalmediaAsset:abc123';
    });
});

test('throws a clear error when LinkedIn does not return an upload URL', function () {
    Storage::fake('public');
    Storage::disk('public')->put('generated-images/test.jpg', 'fake-image-bytes');

    Http::fake([
        '*/v2/assets?action=registerUpload' => Http::response(['value' => []]),
    ]);

    $driver = new LinkedInDriver(linkedInConfig());
    $account = new SocialAccount(['platform' => 'linkedin', 'external_account_id' => 'member-abc123', 'access_token' => 'a-linkedin-token']);

    expect(fn () => $driver->publish($account, 'test', 'generated-images/test.jpg'))
        ->toThrow(SocialPublishingException::class, 'did not return an upload URL');
});

// ── Error handling & retry ──────────────────────────────────────────────

test('surfaces LinkedIn\'s own error message on failure', function () {
    Http::fake([
        '*/v2/ugcPosts' => Http::response(['message' => 'The token used in the request has expired.'], 401),
    ]);

    $driver = new LinkedInDriver(linkedInConfig());
    $account = new SocialAccount(['platform' => 'linkedin', 'external_account_id' => 'member-abc123', 'access_token' => 'expired-token']);

    expect(fn () => $driver->publish($account, 'test'))
        ->toThrow(SocialPublishingException::class, 'The token used in the request has expired.');
});

test('retries once on a 429 rate-limit and succeeds on the second attempt', function () {
    Http::fake([
        '*/v2/ugcPosts' => Http::sequence()
            ->push(['message' => 'Rate limit exceeded'], 429)
            ->push([], 201, ['x-restli-id' => 'urn:li:share:1']),
    ]);

    $driver = new LinkedInDriver(linkedInConfig());
    $account = new SocialAccount(['platform' => 'linkedin', 'external_account_id' => 'member-abc123', 'access_token' => 'a-linkedin-token']);

    $result = $driver->publish($account, 'test');

    expect($result['external_post_id'])->toBe('urn:li:share:1');
});

test('does not retry a non-transient error - fails immediately', function () {
    Http::fake([
        '*/v2/ugcPosts' => Http::response(['message' => 'Invalid request body'], 400),
    ]);

    $driver = new LinkedInDriver(linkedInConfig());
    $account = new SocialAccount(['platform' => 'linkedin', 'external_account_id' => 'member-abc123', 'access_token' => 'a-linkedin-token']);

    expect(fn () => $driver->publish($account, 'test'))->toThrow(SocialPublishingException::class);

    Http::assertSentCount(1);
});

// ── PublishManager integration ───────────────────────────────────────────

test('PublishManager still resolves linkedin to LinkedInDriver', function () {
    $manager = app(\App\Services\SocialPublishing\PublishManager::class);

    expect($manager->driver('linkedin'))->toBeInstanceOf(LinkedInDriver::class);
});

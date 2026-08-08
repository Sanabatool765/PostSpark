<?php

use App\Exceptions\SocialPublishingException;
use App\Models\GeneratedImage;
use App\Models\Generation;
use App\Models\PublishedPost;
use App\Models\SocialAccount;
use App\Models\User;
use App\Models\Variation;
use App\Services\SocialPublishing\LinkedInDriver;
use App\Services\SocialPublishing\MetaGraphDriver;
use App\Services\SocialPublishing\PublishManager;
use App\Services\SocialPublishing\TwitterDriver;

function createPublishVariation(User $user): Variation
{
    $generation = Generation::create([
        'user_id' => $user->id,
        'status' => 'completed',
        'topic' => 'a premium fleece bathrobe',
        'tone' => 'friendly',
        'platform' => 'instagram',
    ]);

    return Variation::create([
        'generation_id' => $generation->id,
        'post_text' => 'Upgrade your winter comfort with our premium fleece bathrobe.',
        'hashtags' => '#cozy #winter',
        'character_count' => 60,
    ]);
}

function createSocialAccount(User $user, string $platform = 'facebook'): SocialAccount
{
    return SocialAccount::create([
        'user_id' => $user->id,
        'provider' => 'meta',
        'platform' => $platform,
        'external_account_id' => 'ext-'.uniqid(),
        'account_name' => 'Test Page',
        'access_token' => 'fake-token',
        'status' => 'connected',
    ]);
}

// ── PublishManager ──────────────────────────────────────────────────────

test('PublishManager resolves the correct driver class per platform', function () {
    $manager = app(PublishManager::class);

    expect($manager->driver('facebook'))->toBeInstanceOf(MetaGraphDriver::class);
    expect($manager->driver('instagram'))->toBeInstanceOf(MetaGraphDriver::class);
    expect($manager->driver('linkedin'))->toBeInstanceOf(LinkedInDriver::class);
    expect($manager->driver('x'))->toBeInstanceOf(TwitterDriver::class);
});

test('PublishManager throws for an unsupported platform', function () {
    $manager = app(PublishManager::class);

    expect(fn () => $manager->driver('tiktok'))->toThrow(SocialPublishingException::class);
});

// All three drivers (Meta, LinkedIn, X) are real implementations now - see
// MetaGraphDriverTest.php, LinkedInDriverTest.php, and TwitterDriverTest.php
// for their dedicated coverage. No placeholder drivers remain.

// ── Publish flow (API) ──────────────────────────────────────────────────

test('publishing records a failed PublishedPost and returns 502, since no real provider exists yet', function () {
    $user = User::factory()->create();
    $variation = createPublishVariation($user);
    $account = createSocialAccount($user);
    Laravel\Sanctum\Sanctum::actingAs($user);

    $response = $this->postJson("/api/variations/{$variation->id}/publish", [
        'social_account_id' => $account->id,
        'caption' => $variation->post_text,
        'hashtags' => $variation->hashtags,
    ]);

    $response->assertStatus(502);

    $post = PublishedPost::first();
    expect($post->status)->toBe('failed');
    expect($post->error_message)->not->toBeNull();
    expect($post->caption)->toBe($variation->post_text);
    expect($post->hashtags)->toBe($variation->hashtags);
    expect($post->platform)->toBe('facebook');
});

test('publishes the client-submitted caption/hashtags rather than re-reading the Variation row, so an unsaved inline edit is not silently discarded', function () {
    $user = User::factory()->create();
    $variation = createPublishVariation($user);
    $account = createSocialAccount($user);
    Laravel\Sanctum\Sanctum::actingAs($user);

    // Simulates a caption edited in the Generator's inline editor (Livewire
    // in-memory state) that was never saved back to the variations table.
    $editedCaption = 'A completely different, freshly edited caption.';

    $this->postJson("/api/variations/{$variation->id}/publish", [
        'social_account_id' => $account->id,
        'caption' => $editedCaption,
        'hashtags' => '#edited',
    ]);

    $post = PublishedPost::first();
    expect($post->caption)->toBe($editedCaption);
    expect($post->caption)->not->toBe($variation->post_text);
    expect($post->hashtags)->toBe('#edited');
});

test('rejects publishing a variation belonging to another user', function () {
    $owner = User::factory()->create();
    $variation = createPublishVariation($owner);
    $account = createSocialAccount($owner);

    $intruder = User::factory()->create();
    Laravel\Sanctum\Sanctum::actingAs($intruder);

    $response = $this->postJson("/api/variations/{$variation->id}/publish", [
        'social_account_id' => $account->id,
    ]);

    $response->assertStatus(403);
    expect(PublishedPost::count())->toBe(0);
});

test('rejects publishing via a social account belonging to another user', function () {
    $user = User::factory()->create();
    $variation = createPublishVariation($user);

    $otherUser = User::factory()->create();
    $otherAccount = createSocialAccount($otherUser);

    Laravel\Sanctum\Sanctum::actingAs($user);

    $response = $this->postJson("/api/variations/{$variation->id}/publish", [
        'social_account_id' => $otherAccount->id,
        'caption' => 'Some caption.',
    ]);

    $response->assertStatus(403);
    expect(PublishedPost::count())->toBe(0);
});

test('requires a valid social_account_id', function () {
    $user = User::factory()->create();
    $variation = createPublishVariation($user);
    Laravel\Sanctum\Sanctum::actingAs($user);

    $response = $this->postJson("/api/variations/{$variation->id}/publish", []);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['social_account_id', 'caption']);
});

test('publishing includes an owned generated image when provided', function () {
    $user = User::factory()->create();
    $variation = createPublishVariation($user);
    $account = createSocialAccount($user);
    $image = GeneratedImage::create([
        'user_id' => $user->id,
        'variation_id' => $variation->id,
        'provider' => 'pollinations',
        'status' => 'completed',
        'prompt' => 'a bathrobe',
        'image_path' => 'generated-images/test.jpg',
    ]);

    Laravel\Sanctum\Sanctum::actingAs($user);

    $this->postJson("/api/variations/{$variation->id}/publish", [
        'social_account_id' => $account->id,
        'generated_image_id' => $image->id,
        'caption' => $variation->post_text,
        'hashtags' => $variation->hashtags,
    ])->assertStatus(502); // still fails - no real provider - but should reach the driver, not bail on validation

    expect(PublishedPost::first()->generated_image_id)->toBe($image->id);
});

test('publishing without a generated_image_id publishes text-only, with a null image path', function () {
    $user = User::factory()->create();
    $variation = createPublishVariation($user);
    $account = createSocialAccount($user);

    $this->mock(\App\Services\SocialPublishing\PublishManager::class, function ($mock) {
        $mock->shouldReceive('driver')->andReturn(new class implements \App\Contracts\PublishProviderInterface
        {
            public function getAuthorizationUrl(string $redirectUri, string $state): string
            {
                return '';
            }

            public function handleCallback(string $code, string $redirectUri): array
            {
                return [];
            }

            public function publish(\App\Models\SocialAccount $account, string $caption, ?string $imagePath = null): array
            {
                expect($imagePath)->toBeNull();

                return ['external_post_id' => 'post-1', 'external_post_url' => 'https://example.test/post-1'];
            }
        });
    });

    Laravel\Sanctum\Sanctum::actingAs($user);

    $response = $this->postJson("/api/variations/{$variation->id}/publish", [
        'social_account_id' => $account->id,
        'caption' => $variation->post_text,
    ]);

    $response->assertCreated();
    expect(PublishedPost::first()->generated_image_id)->toBeNull();
    expect(PublishedPost::first()->status)->toBe('published');
});

test('publishing with a generated_image_id passes that image\'s stored path to the driver', function () {
    $user = User::factory()->create();
    $variation = createPublishVariation($user);
    $account = createSocialAccount($user);
    $image = GeneratedImage::create([
        'user_id' => $user->id,
        'variation_id' => $variation->id,
        'provider' => 'pollinations',
        'status' => 'completed',
        'prompt' => 'a bathrobe',
        'image_path' => 'generated-images/specific-image.jpg',
    ]);

    $this->mock(\App\Services\SocialPublishing\PublishManager::class, function ($mock) use ($image) {
        $mock->shouldReceive('driver')->andReturn(new class($image) implements \App\Contracts\PublishProviderInterface
        {
            public function __construct(private GeneratedImage $expectedImage)
            {
            }

            public function getAuthorizationUrl(string $redirectUri, string $state): string
            {
                return '';
            }

            public function handleCallback(string $code, string $redirectUri): array
            {
                return [];
            }

            public function publish(\App\Models\SocialAccount $account, string $caption, ?string $imagePath = null): array
            {
                expect($imagePath)->toBe($this->expectedImage->image_path);

                return ['external_post_id' => 'post-2', 'external_post_url' => 'https://example.test/post-2'];
            }
        });
    });

    Laravel\Sanctum\Sanctum::actingAs($user);

    $response = $this->postJson("/api/variations/{$variation->id}/publish", [
        'social_account_id' => $account->id,
        'generated_image_id' => $image->id,
        'caption' => $variation->post_text,
    ]);

    $response->assertCreated();
    expect(PublishedPost::first()->generated_image_id)->toBe($image->id);
});

test('the caption sent to the driver combines caption and hashtags', function () {
    $user = User::factory()->create();
    $variation = createPublishVariation($user);
    $account = createSocialAccount($user);

    $this->mock(\App\Services\SocialPublishing\PublishManager::class, function ($mock) {
        $mock->shouldReceive('driver')->andReturn(new class implements \App\Contracts\PublishProviderInterface
        {
            public function getAuthorizationUrl(string $redirectUri, string $state): string
            {
                return '';
            }

            public function handleCallback(string $code, string $redirectUri): array
            {
                return [];
            }

            public function publish(\App\Models\SocialAccount $account, string $caption, ?string $imagePath = null): array
            {
                expect($caption)->toContain('My caption text')->toContain('#one #two');

                return ['external_post_id' => 'post-3', 'external_post_url' => null];
            }
        });
    });

    Laravel\Sanctum\Sanctum::actingAs($user);

    $this->postJson("/api/variations/{$variation->id}/publish", [
        'social_account_id' => $account->id,
        'caption' => 'My caption text',
        'hashtags' => '#one #two',
    ])->assertCreated();
});

test('rejects publishing with a generated image belonging to another user', function () {
    $user = User::factory()->create();
    $variation = createPublishVariation($user);
    $account = createSocialAccount($user);

    $otherUser = User::factory()->create();
    $otherVariation = createPublishVariation($otherUser);
    $otherImage = GeneratedImage::create([
        'user_id' => $otherUser->id,
        'variation_id' => $otherVariation->id,
        'provider' => 'pollinations',
        'status' => 'completed',
        'prompt' => 'a bathrobe',
        'image_path' => 'generated-images/other.jpg',
    ]);

    Laravel\Sanctum\Sanctum::actingAs($user);

    $response = $this->postJson("/api/variations/{$variation->id}/publish", [
        'social_account_id' => $account->id,
        'generated_image_id' => $otherImage->id,
        'caption' => 'Some caption.',
    ]);

    $response->assertStatus(403);
    expect(PublishedPost::count())->toBe(0);
});

// ── Image gallery data (Generator) ──────────────────────────────────────

test('the Generator exposes every completed generated image for a variation, not just the most recent', function () {
    $user = User::factory()->create();
    $generation = Generation::create([
        'user_id' => $user->id,
        'batch_id' => 'batch-1',
        'status' => 'completed',
        'topic' => 'a premium fleece bathrobe',
        'tone' => 'friendly',
        'platform' => 'instagram',
    ]);
    $variation = Variation::create([
        'generation_id' => $generation->id,
        'post_text' => 'Upgrade your winter comfort with our premium fleece bathrobe.',
        'hashtags' => '#cozy #winter',
        'character_count' => 60,
    ]);

    $image1 = GeneratedImage::create([
        'user_id' => $user->id, 'variation_id' => $variation->id, 'provider' => 'pollinations',
        'status' => 'completed', 'prompt' => 'p1', 'image_path' => 'generated-images/one.jpg',
    ]);
    $image2 = GeneratedImage::create([
        'user_id' => $user->id, 'variation_id' => $variation->id, 'provider' => 'pollinations',
        'status' => 'completed', 'prompt' => 'p2', 'image_path' => 'generated-images/two.jpg',
    ]);
    // A failed generation should never show up in the gallery.
    GeneratedImage::create([
        'user_id' => $user->id, 'variation_id' => $variation->id, 'provider' => 'pollinations',
        'status' => 'failed', 'prompt' => 'p3', 'error_message' => 'boom',
    ]);

    $component = Livewire\Livewire::actingAs($user)->test(App\Livewire\Generator::class);
    $component->set('batchId', 'batch-1');
    $component->set('processingState', 'processing');
    $component->call('checkBatchStatus');

    $images = $component->get('results')['instagram']['variations'][0]['images'];

    expect($images)->toHaveCount(2);
    expect(collect($images)->pluck('id')->all())->toBe([$image1->id, $image2->id]);
});

// ── Account connection (OAuth redirect/callback) ────────────────────────

test('the connect redirect gracefully redirects back with an error instead of a raw 500', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get('/social/facebook/redirect');

    $response->assertRedirect(route('social-accounts'));
    $response->assertSessionHas('error');
});

test('the OAuth callback rejects a mismatched state', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get('/social/facebook/callback?code=abc&state=wrong');

    $response->assertRedirect(route('social-accounts'));
    $response->assertSessionHas('error');
    expect(SocialAccount::count())->toBe(0);
});

// ── Disconnect (Livewire) ───────────────────────────────────────────────

test('a user can disconnect their own social account via the Livewire component', function () {
    $user = User::factory()->create();
    $account = createSocialAccount($user);

    Livewire\Livewire::actingAs($user)
        ->test(App\Livewire\SocialAccounts::class)
        ->call('disconnect', $account->id);

    expect($account->fresh()->status)->toBe('revoked');
});

test('a user cannot disconnect another user\'s social account', function () {
    $owner = User::factory()->create();
    $account = createSocialAccount($owner);

    $intruder = User::factory()->create();

    Livewire\Livewire::actingAs($intruder)
        ->test(App\Livewire\SocialAccounts::class)
        ->call('disconnect', $account->id);

    expect($account->fresh()->status)->toBe('connected');
});

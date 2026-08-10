<?php

/**
 * Module 3: end-to-end integration between the standalone AI Image Generator
 * (Modules 1-2) and the pre-existing caption + social publishing pipeline.
 * Verifies the seams connect correctly - not re-testing what's already
 * covered in isolation by DirectPromptImageGenerationTest.php,
 * AiImageGeneratorUiTest.php, or PublishTest.php.
 *
 * KNOWN LIMITATION (see requirement #10): thumbnail click-to-select and the
 * <a download> behavior are pure client-side Alpine/browser behavior. Pest
 * feature tests execute PHP, not JavaScript - there is no way to genuinely
 * test "clicking a thumbnail" or "the file downloads" without browser
 * automation (Dusk), which is explicitly out of scope for this module. What
 * IS verified below: that the correct ids/URLs/state reach the rendered
 * HTML and API responses in every case, which is what the client-side code
 * actually acts on.
 */

use App\Contracts\ImageProviderInterface;
use App\Contracts\PublishProviderInterface;
use App\Models\GeneratedImage;
use App\Models\Generation;
use App\Models\PublishedPost;
use App\Models\SocialAccount;
use App\Models\User;
use App\Models\Variation;
use App\Services\ImageGeneration\ImageGenerationManager;
use App\Services\SocialPublishing\PublishManager;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('public');
    config(['services.anthropic.fake' => true]);
});

function fakeImageDriverForIntegration(): void
{
    test()->mock(ImageGenerationManager::class, function ($mock) {
        $mock->shouldReceive('driver')->andReturn(new class implements ImageProviderInterface
        {
            public function generate(string $prompt): string
            {
                return 'fake-image-bytes';
            }
        });
    });
}

/**
 * A publish driver that succeeds and records exactly what it was called
 * with, so tests can assert on the image path / caption the pipeline
 * actually delivered - not just that a 201 came back.
 */
function fakePublishDriverCapturing(array &$calls): void
{
    test()->mock(PublishManager::class, function ($mock) use (&$calls) {
        $mock->shouldReceive('driver')->andReturn(new class(function ($account, $caption, $imagePath) use (&$calls) {
            $calls[] = ['account_id' => $account->id, 'caption' => $caption, 'image_path' => $imagePath];
        }) implements PublishProviderInterface
        {
            public function __construct(private $onPublish)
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

            public function publish(SocialAccount $account, string $caption, ?string $imagePath = null): array
            {
                ($this->onPublish)($account, $caption, $imagePath);

                return ['external_post_id' => 'post-'.uniqid(), 'external_post_url' => 'https://example.test/post'];
            }
        });
    });
}

function integrationVariation(User $user): Variation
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

function integrationSocialAccount(User $user, string $platform = 'facebook'): SocialAccount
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

// ── 1. Complete workflow, end to end ─────────────────────────────────────

test('complete workflow: prompt -> generate -> gallery -> select -> attach -> caption gallery -> publish with that image', function () {
    fakeImageDriverForIntegration();

    $user = User::factory()->create(['credits' => 10]);
    $variation = integrationVariation($user);
    $account = integrationSocialAccount($user);
    Sanctum::actingAs($user);

    // 1. User enters image prompt -> Generate AI Image
    $generated = $this->postJson('/api/images/generate', [
        'prompt' => 'Luxury premium white fleece bathrobe in a modern elegant bathroom, warm lighting',
    ])->assertCreated()->json();

    // 2. Image appears in gallery - i.e. exists, owned, standalone.
    $image = GeneratedImage::find($generated['id']);
    expect($image)->not->toBeNull();
    expect($image->user_id)->toBe($user->id);
    expect($image->variation_id)->toBeNull();

    // 3. Select image -> Use for Post -> attach to the selected caption variation.
    $this->patchJson("/api/generated-images/{$image->id}/attach", [
        'variation_id' => $variation->id,
    ])->assertOk();

    // 4. Existing caption card/gallery shows the image (same relationship
    // Generator::refreshBatchResults() already reads - no new display code).
    expect($variation->fresh()->generatedImages->pluck('id')->all())->toBe([$image->id]);

    // 5-8. User selects the image, selects a social account, existing Publish
    // flow receives caption + hashtags + generated_image_id + account.
    $calls = [];
    fakePublishDriverCapturing($calls);

    $response = $this->postJson("/api/variations/{$variation->id}/publish", [
        'social_account_id' => $account->id,
        'generated_image_id' => $image->id,
        'caption' => $variation->post_text,
        'hashtags' => $variation->hashtags,
    ]);

    $response->assertCreated();
    expect($calls)->toHaveCount(1);
    expect($calls[0]['image_path'])->toBe($image->fresh()->image_path);
    expect($calls[0]['caption'])->toContain($variation->post_text)->toContain($variation->hashtags);
    expect($calls[0]['account_id'])->toBe($account->id);

    $post = PublishedPost::first();
    expect($post->status)->toBe('published');
    expect($post->generated_image_id)->toBe($image->id);
    expect($post->variation_id)->toBe($variation->id);
});

// ── 2. Use for Post does not duplicate the image ─────────────────────────

test('Use for Post attaches the existing GeneratedImage row - it does not create a duplicate', function () {
    fakeImageDriverForIntegration();

    $user = User::factory()->create(['credits' => 10]);
    $variation = integrationVariation($user);
    Sanctum::actingAs($user);

    $created = $this->postJson('/api/images/generate', ['prompt' => 'A cozy bathrobe'])->json();
    expect(GeneratedImage::count())->toBe(1);

    $this->patchJson("/api/generated-images/{$created['id']}/attach", [
        'variation_id' => $variation->id,
    ])->assertOk();

    // Still exactly one row - same id, now with variation_id set.
    expect(GeneratedImage::count())->toBe(1);
    expect(GeneratedImage::first()->id)->toBe($created['id']);
});

// ── 3. Standalone image usable with existing/edited caption, hashtags, multi-account ─

test('a standalone image publishes correctly with the caption exactly as it exists in the database', function () {
    fakeImageDriverForIntegration();
    $calls = [];

    $user = User::factory()->create(['credits' => 10]);
    $variation = integrationVariation($user);
    $account = integrationSocialAccount($user);
    Sanctum::actingAs($user);

    $created = $this->postJson('/api/images/generate', ['prompt' => 'A cozy bathrobe'])->json();
    $this->patchJson("/api/generated-images/{$created['id']}/attach", ['variation_id' => $variation->id]);

    fakePublishDriverCapturing($calls);

    $this->postJson("/api/variations/{$variation->id}/publish", [
        'social_account_id' => $account->id,
        'generated_image_id' => $created['id'],
        'caption' => $variation->post_text,
        'hashtags' => $variation->hashtags,
    ])->assertCreated();

    expect($calls[0]['caption'])->toContain($variation->post_text);
});

test('a standalone image publishes correctly with a caption edited client-side, not the stale database row', function () {
    fakeImageDriverForIntegration();
    $calls = [];

    $user = User::factory()->create(['credits' => 10]);
    $variation = integrationVariation($user);
    $account = integrationSocialAccount($user);
    Sanctum::actingAs($user);

    $created = $this->postJson('/api/images/generate', ['prompt' => 'A cozy bathrobe'])->json();
    $this->patchJson("/api/generated-images/{$created['id']}/attach", ['variation_id' => $variation->id]);

    fakePublishDriverCapturing($calls);

    $editedCaption = 'A totally rewritten caption the user typed in the inline editor.';

    $this->postJson("/api/variations/{$variation->id}/publish", [
        'social_account_id' => $account->id,
        'generated_image_id' => $created['id'],
        'caption' => $editedCaption,
        'hashtags' => '#edited',
    ])->assertCreated();

    expect($calls[0]['caption'])->toContain($editedCaption)->not->toContain($variation->post_text);
    // The image itself is unaffected by the caption text used to publish it.
    expect(PublishedPost::first()->generated_image_id)->toBe($created['id']);
});

test('a standalone image publishes correctly to multiple social accounts, each request preserving the selected image', function () {
    fakeImageDriverForIntegration();
    $calls = [];

    $user = User::factory()->create(['credits' => 10]);
    $variation = integrationVariation($user);
    $facebook = integrationSocialAccount($user, 'facebook');
    $instagram = integrationSocialAccount($user, 'instagram');
    Sanctum::actingAs($user);

    $created = $this->postJson('/api/images/generate', ['prompt' => 'A cozy bathrobe'])->json();
    $this->patchJson("/api/generated-images/{$created['id']}/attach", ['variation_id' => $variation->id]);

    fakePublishDriverCapturing($calls);

    // Mirrors the actual frontend behavior (post-actions.blade.php): one
    // publish request per selected account, not a reshaped batch endpoint.
    foreach ([$facebook, $instagram] as $account) {
        $this->postJson("/api/variations/{$variation->id}/publish", [
            'social_account_id' => $account->id,
            'generated_image_id' => $created['id'],
            'caption' => $variation->post_text,
            'hashtags' => $variation->hashtags,
        ])->assertCreated();
    }

    expect($calls)->toHaveCount(2);
    expect($calls[0]['image_path'])->toBe($created['id'] ? GeneratedImage::find($created['id'])->image_path : null);
    expect($calls[1]['image_path'])->toBe($calls[0]['image_path']);
    expect(PublishedPost::count())->toBe(2);
    expect(PublishedPost::pluck('generated_image_id')->unique()->all())->toBe([$created['id']]);
});

// ── 4. Text-only publishing still works ──────────────────────────────────

test('text-only publishing still works when no image is selected', function () {
    $calls = [];

    $user = User::factory()->create();
    $variation = integrationVariation($user);
    $account = integrationSocialAccount($user);
    Sanctum::actingAs($user);

    fakePublishDriverCapturing($calls);

    $response = $this->postJson("/api/variations/{$variation->id}/publish", [
        'social_account_id' => $account->id,
        'caption' => $variation->post_text,
        'hashtags' => $variation->hashtags,
    ]);

    $response->assertCreated();
    expect($calls[0]['image_path'])->toBeNull();
    expect(PublishedPost::first()->generated_image_id)->toBeNull();
});

// ── 5. Caption-generated and standalone images share the identical pipeline ─

test('caption-generated and standalone-generated images are the same model, flowing through the identical publish path', function () {
    fakeImageDriverForIntegration();
    $calls = [];

    $user = User::factory()->create(['credits' => 10]);
    $variationA = integrationVariation($user);
    $variationB = integrationVariation($user);
    $account = integrationSocialAccount($user);
    Sanctum::actingAs($user);

    // Caption-generated (existing "Generate Image" per-card flow).
    $captionImage = $this->postJson("/api/variations/{$variationA->id}/generate-image")->json();

    // Standalone (new direct-prompt flow), attached after the fact.
    $standaloneImage = $this->postJson('/api/images/generate', ['prompt' => 'A red apple'])->json();
    $this->patchJson("/api/generated-images/{$standaloneImage['id']}/attach", ['variation_id' => $variationB->id]);

    expect(GeneratedImage::find($captionImage['id']))->toBeInstanceOf(GeneratedImage::class);
    expect(GeneratedImage::find($standaloneImage['id']))->toBeInstanceOf(GeneratedImage::class);

    fakePublishDriverCapturing($calls);

    // Same PublishController::store() / PublishService::publish() code path
    // for both - no special-casing by origin.
    $this->postJson("/api/variations/{$variationA->id}/publish", [
        'social_account_id' => $account->id, 'generated_image_id' => $captionImage['id'], 'caption' => 'a',
    ])->assertCreated();

    $this->postJson("/api/variations/{$variationB->id}/publish", [
        'social_account_id' => $account->id, 'generated_image_id' => $standaloneImage['id'], 'caption' => 'b',
    ])->assertCreated();

    expect($calls)->toHaveCount(2);
    expect($calls[0]['image_path'])->toBe(GeneratedImage::find($captionImage['id'])->image_path);
    expect($calls[1]['image_path'])->toBe(GeneratedImage::find($standaloneImage['id'])->image_path);
});

// ── 6. Ownership / security ──────────────────────────────────────────────

test('User A cannot attach User B\'s image to their own caption', function () {
    fakeImageDriverForIntegration();

    $userB = User::factory()->create(['credits' => 10]);
    Sanctum::actingAs($userB);
    $bImage = $this->postJson('/api/images/generate', ['prompt' => 'test'])->json();

    $userA = User::factory()->create();
    $aVariation = integrationVariation($userA);
    Sanctum::actingAs($userA);

    $response = $this->patchJson("/api/generated-images/{$bImage['id']}/attach", [
        'variation_id' => $aVariation->id,
    ]);

    $response->assertStatus(403);
    expect(GeneratedImage::find($bImage['id'])->variation_id)->toBeNull();
});

test('User A cannot publish using User B\'s generated image', function () {
    fakeImageDriverForIntegration();

    $userB = User::factory()->create(['credits' => 10]);
    $bVariation = integrationVariation($userB);
    Sanctum::actingAs($userB);
    $bImage = $this->postJson('/api/images/generate', ['prompt' => 'test'])->json();
    $this->patchJson("/api/generated-images/{$bImage['id']}/attach", ['variation_id' => $bVariation->id]);

    $userA = User::factory()->create();
    $aVariation = integrationVariation($userA);
    $aAccount = integrationSocialAccount($userA);
    Sanctum::actingAs($userA);

    $response = $this->postJson("/api/variations/{$aVariation->id}/publish", [
        'social_account_id' => $aAccount->id,
        'generated_image_id' => $bImage['id'],
        'caption' => 'stolen image attempt',
    ]);

    $response->assertStatus(403);
    expect(PublishedPost::count())->toBe(0);
});

test('User A cannot access User B\'s generated image through the attach endpoint at all, even to attach it to nothing meaningful', function () {
    fakeImageDriverForIntegration();

    $userB = User::factory()->create(['credits' => 10]);
    Sanctum::actingAs($userB);
    $bImage = $this->postJson('/api/images/generate', ['prompt' => 'test'])->json();

    $userA = User::factory()->create();
    $aVariation = integrationVariation($userA);
    Sanctum::actingAs($userA);

    // Ownership is checked on the image itself before the variation is even
    // considered - confirmed by using a variation A genuinely owns.
    $response = $this->patchJson("/api/generated-images/{$bImage['id']}/attach", [
        'variation_id' => $aVariation->id,
    ]);

    $response->assertStatus(403);
});

// ── 7. Image lifecycle: generate -> attach -> regenerate -> delete ──────

test('image lifecycle: generate, attach, regenerate adds a second independent image, delete removes only the targeted one', function () {
    fakeImageDriverForIntegration();

    $user = User::factory()->create(['credits' => 10]);
    $variation = integrationVariation($user);
    Sanctum::actingAs($user);

    // Generate.
    $first = $this->postJson('/api/images/generate', ['prompt' => 'first version'])->json();

    // Attach (Select + Use for Post).
    $this->patchJson("/api/generated-images/{$first['id']}/attach", ['variation_id' => $variation->id])->assertOk();

    // Regenerate ("Generate Again") - a second, independent row, gallery grows to 2.
    $second = $this->postJson('/api/images/generate', ['prompt' => 'second version'])->json();
    expect($second['id'])->not->toBe($first['id']);
    expect(GeneratedImage::where('user_id', $user->id)->count())->toBe(2);

    // Delete the first one only.
    $this->deleteJson("/api/generated-images/{$first['id']}")->assertOk();

    expect(GeneratedImage::find($first['id']))->toBeNull();
    expect(GeneratedImage::find($second['id']))->not->toBeNull();
    // The variation's gallery relationship simply shrinks - no dangling
    // reference, no exception, nothing else needs to change.
    expect($variation->fresh()->generatedImages->pluck('id')->all())->toBe([]);
});

test('deleting an already-published image does not leave a broken reference on the PublishedPost - it nulls out cleanly', function () {
    fakeImageDriverForIntegration();
    $calls = [];

    $user = User::factory()->create(['credits' => 10]);
    $variation = integrationVariation($user);
    $account = integrationSocialAccount($user);
    Sanctum::actingAs($user);

    $created = $this->postJson('/api/images/generate', ['prompt' => 'test'])->json();
    $this->patchJson("/api/generated-images/{$created['id']}/attach", ['variation_id' => $variation->id]);

    fakePublishDriverCapturing($calls);
    $this->postJson("/api/variations/{$variation->id}/publish", [
        'social_account_id' => $account->id,
        'generated_image_id' => $created['id'],
        'caption' => $variation->post_text,
    ])->assertCreated();

    $post = PublishedPost::first();
    expect($post->generated_image_id)->toBe($created['id']);

    $this->deleteJson("/api/generated-images/{$created['id']}")->assertOk();

    // The published post itself is untouched - only its dangling FK is
    // nulled (generated_images.generated_image_id is nullOnDelete()), so
    // there's no broken reference and no accidental cascade-delete of
    // publish history.
    expect(PublishedPost::find($post->id))->not->toBeNull();
    expect($post->fresh()->generated_image_id)->toBeNull();
});

// ── deleted image cannot be published ────────────────────────────────────

test('an image id that no longer exists cannot be used to publish', function () {
    fakeImageDriverForIntegration();

    $user = User::factory()->create(['credits' => 10]);
    $variation = integrationVariation($user);
    $account = integrationSocialAccount($user);
    Sanctum::actingAs($user);

    $created = $this->postJson('/api/images/generate', ['prompt' => 'test'])->json();
    $this->deleteJson("/api/generated-images/{$created['id']}")->assertOk();

    $response = $this->postJson("/api/variations/{$variation->id}/publish", [
        'social_account_id' => $account->id,
        'generated_image_id' => $created['id'],
        'caption' => 'trying to publish a deleted image',
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors('generated_image_id');
    expect(PublishedPost::count())->toBe(0);
});

// ── 8. Provider independence ─────────────────────────────────────────────

test('no UI or publishing code references Pollinations directly - provider selection stays inside ImageGenerationManager', function () {
    $scanPaths = [
        base_path('resources/views'),
        app_path('Livewire'),
        app_path('Http/Controllers'),
        app_path('Services/SocialPublishing'),
    ];

    $offenders = [];

    foreach ($scanPaths as $path) {
        $files = \Illuminate\Support\Facades\File::allFiles($path);

        foreach ($files as $file) {
            if (stripos($file->getContents(), 'pollinations') !== false) {
                $offenders[] = $file->getRelativePathname();
            }
        }
    }

    expect($offenders)->toBe([]);
});

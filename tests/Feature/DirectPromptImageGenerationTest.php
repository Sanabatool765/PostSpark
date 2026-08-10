<?php

use App\Contracts\ImageProviderInterface;
use App\Exceptions\ImageGenerationException;
use App\Models\GeneratedImage;
use App\Models\Generation;
use App\Models\User;
use App\Models\Variation;
use App\Services\ImageGeneration\ImageGenerationManager;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Storage::fake('public');
    config(['services.anthropic.fake' => true]); // ImagePromptBuilder skips the real Gemini call
    // Pinned explicitly rather than relying on whichever provider is the
    // app's current default - this file's driver is a fake stub regardless,
    // but its "provider" column assertion (below) is only meaningful against
    // a known, fixed provider name.
    config(['image_generation.provider' => 'pollinations']);
});

function fakeDirectImageDriver(): void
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

function createVariationForUser(User $user): Variation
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

// ── Direct prompt generation ─────────────────────────────────────────────

test('generates an image directly from a prompt with no variation involved', function () {
    fakeDirectImageDriver();

    $user = User::factory()->create(['credits' => 10]);
    Sanctum::actingAs($user);

    $response = $this->postJson('/api/images/generate', [
        'prompt' => 'Luxury premium white fleece bathrobe in a modern elegant bathroom, warm lighting',
    ]);

    $response->assertCreated();
    $response->assertJsonStructure(['id', 'image_url', 'prompt', 'provider']);

    expect($user->fresh()->credits)->toBe(9);

    $image = GeneratedImage::first();
    expect($image->status)->toBe('completed');
    expect($image->user_id)->toBe($user->id);
    expect($image->variation_id)->toBeNull();
    expect($image->provider)->toBe('pollinations');
    expect($image->prompt)->toBe('Luxury premium white fleece bathrobe in a modern elegant bathroom, warm lighting');

    Storage::disk('public')->assertExists($image->image_path);
});

test('requires authentication', function () {
    $response = $this->postJson('/api/images/generate', ['prompt' => 'A red apple']);

    $response->assertStatus(401);
});

test('rejects a missing prompt', function () {
    $user = User::factory()->create(['credits' => 10]);
    Sanctum::actingAs($user);

    $response = $this->postJson('/api/images/generate', []);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors('prompt');
});

test('rejects a prompt that is too short', function () {
    $user = User::factory()->create(['credits' => 10]);
    Sanctum::actingAs($user);

    $response = $this->postJson('/api/images/generate', ['prompt' => 'hi']);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors('prompt');
});

test('rejects a prompt over the maximum length', function () {
    $user = User::factory()->create(['credits' => 10]);
    Sanctum::actingAs($user);

    $response = $this->postJson('/api/images/generate', ['prompt' => str_repeat('a', 1001)]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors('prompt');
});

test('rejects generation when the user has no credits left', function () {
    fakeDirectImageDriver();

    $user = User::factory()->create(['credits' => 0]);
    Sanctum::actingAs($user);

    $response = $this->postJson('/api/images/generate', ['prompt' => 'A red apple on a table']);

    $response->assertStatus(402);
    expect(GeneratedImage::count())->toBe(0);
});

test('a provider failure is caught, recorded as a failed row, never exposes the raw error, and does not spend a credit', function () {
    test()->mock(ImageGenerationManager::class, function ($mock) {
        $mock->shouldReceive('driver')->andReturn(new class implements ImageProviderInterface
        {
            public function generate(string $prompt): string
            {
                throw new ImageGenerationException('Pollinations request failed: simulated 503 from upstream');
            }
        });
    });

    $user = User::factory()->create(['credits' => 10]);
    Sanctum::actingAs($user);

    $response = $this->postJson('/api/images/generate', ['prompt' => 'A red apple on a table']);

    $response->assertStatus(502);
    $response->assertJsonMissing(['message' => 'Pollinations request failed: simulated 503 from upstream']);
    expect($response->json('message'))->toBe('Image generation failed. Please try again.');

    expect($user->fresh()->credits)->toBe(10);

    $image = GeneratedImage::first();
    expect($image->status)->toBe('failed');
    expect($image->variation_id)->toBeNull();
    expect($image->error_message)->toContain('simulated 503');
    expect($image->image_path)->toBeNull();
});

test('deletes a standalone (no-variation) generated image and its stored file', function () {
    fakeDirectImageDriver();

    $user = User::factory()->create(['credits' => 10]);
    Sanctum::actingAs($user);
    $created = $this->postJson('/api/images/generate', ['prompt' => 'A red apple'])->json();

    $image = GeneratedImage::find($created['id']);
    Storage::disk('public')->assertExists($image->image_path);

    $response = $this->deleteJson("/api/generated-images/{$image->id}");

    $response->assertOk();
    Storage::disk('public')->assertMissing($image->image_path);
    expect(GeneratedImage::find($image->id))->toBeNull();
});

// ── Attach ("Use for Post") ──────────────────────────────────────────────

test('attaches a standalone image to a caption, making it visible in that caption\'s own gallery', function () {
    fakeDirectImageDriver();

    $user = User::factory()->create(['credits' => 10]);
    Sanctum::actingAs($user);
    $variation = createVariationForUser($user);

    $created = $this->postJson('/api/images/generate', ['prompt' => 'A red apple'])->json();
    expect(GeneratedImage::find($created['id'])->variation_id)->toBeNull();

    $response = $this->patchJson("/api/generated-images/{$created['id']}/attach", [
        'variation_id' => $variation->id,
    ]);

    $response->assertOk();
    expect(GeneratedImage::find($created['id'])->variation_id)->toBe($variation->id);

    // The exact relationship the existing per-caption gallery (Generator::refreshBatchResults())
    // reads from - no new display code needed once attached.
    expect($variation->fresh()->generatedImages->pluck('id')->all())->toBe([$created['id']]);
});

test('rejects attaching an image that belongs to another user', function () {
    fakeDirectImageDriver();

    $owner = User::factory()->create(['credits' => 10]);
    Sanctum::actingAs($owner);
    $created = $this->postJson('/api/images/generate', ['prompt' => 'A red apple'])->json();

    $intruder = User::factory()->create(['credits' => 10]);
    Sanctum::actingAs($intruder);
    $variation = createVariationForUser($intruder);

    $response = $this->patchJson("/api/generated-images/{$created['id']}/attach", [
        'variation_id' => $variation->id,
    ]);

    $response->assertStatus(403);
    expect(GeneratedImage::find($created['id'])->variation_id)->toBeNull();
});

test('rejects attaching to a caption that belongs to another user', function () {
    fakeDirectImageDriver();

    $user = User::factory()->create(['credits' => 10]);
    Sanctum::actingAs($user);
    $created = $this->postJson('/api/images/generate', ['prompt' => 'A red apple'])->json();

    $someoneElse = User::factory()->create();
    $theirVariation = createVariationForUser($someoneElse);

    $response = $this->patchJson("/api/generated-images/{$created['id']}/attach", [
        'variation_id' => $theirVariation->id,
    ]);

    $response->assertStatus(403);
    expect(GeneratedImage::find($created['id'])->variation_id)->toBeNull();
});

test('rejects attaching without a variation_id', function () {
    fakeDirectImageDriver();

    $user = User::factory()->create(['credits' => 10]);
    Sanctum::actingAs($user);
    $created = $this->postJson('/api/images/generate', ['prompt' => 'A red apple'])->json();

    $response = $this->patchJson("/api/generated-images/{$created['id']}/attach", []);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors('variation_id');
});

test('rejects attaching to a variation id that does not exist', function () {
    fakeDirectImageDriver();

    $user = User::factory()->create(['credits' => 10]);
    Sanctum::actingAs($user);
    $created = $this->postJson('/api/images/generate', ['prompt' => 'A red apple'])->json();

    $response = $this->patchJson("/api/generated-images/{$created['id']}/attach", [
        'variation_id' => 999999,
    ]);

    $response->assertStatus(422);
});

// ── Provider-facing prompt enhancement ───────────────────────────────────

test('the provider receives a quality-enhanced prompt, but the stored/displayed prompt stays exactly what the user typed', function () {
    $capturedPrompt = null;

    test()->mock(ImageGenerationManager::class, function ($mock) use (&$capturedPrompt) {
        $mock->shouldReceive('driver')->andReturn(new class($capturedPrompt) implements ImageProviderInterface
        {
            public function __construct(private mixed &$capturedPrompt)
            {
            }

            public function generate(string $prompt): string
            {
                $this->capturedPrompt = $prompt;

                return 'fake-image-bytes';
            }
        });
    });

    $user = User::factory()->create(['credits' => 10]);
    Sanctum::actingAs($user);

    $rawPrompt = 'A premium white fleece bathrobe in a modern bathroom';

    $response = $this->postJson('/api/images/generate', ['prompt' => $rawPrompt]);

    $response->assertCreated();

    // The provider gets the raw prompt plus quality-oriented instructions appended.
    expect($capturedPrompt)->toStartWith($rawPrompt)
        ->and($capturedPrompt)->not->toBe($rawPrompt)
        ->and($capturedPrompt)->toContain('photorealistic')
        ->and($capturedPrompt)->toContain('sharp focus');

    // But everything the user sees - the API response and the stored row - keeps the raw prompt untouched.
    expect($response->json('prompt'))->toBe($rawPrompt);
    expect(GeneratedImage::first()->prompt)->toBe($rawPrompt);
});

// ── generateFor() unaffected ─────────────────────────────────────────────

test('caption-based generation (generateFor) still sets variation_id as before', function () {
    fakeDirectImageDriver();

    $user = User::factory()->create(['credits' => 10]);
    $variation = createVariationForUser($user);
    Sanctum::actingAs($user);

    $response = $this->postJson("/api/variations/{$variation->id}/generate-image");

    $response->assertCreated();
    expect(GeneratedImage::first()->variation_id)->toBe($variation->id);
});

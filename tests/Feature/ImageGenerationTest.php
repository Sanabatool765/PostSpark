<?php

use App\Contracts\ImageProviderInterface;
use App\Exceptions\ImageGenerationException;
use App\Models\GeneratedImage;
use App\Models\Generation;
use App\Models\Team;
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

/**
 * Swaps the real provider driver for a stub that returns fixed bytes,
 * without touching ImageGenerationService's own logic (status handling,
 * storage, credit-adjacent record keeping all still run for real).
 */
function fakeImageDriver(): void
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

function createVariation(User $user, ?int $teamId = null): Variation
{
    $generation = Generation::create([
        'user_id' => $user->id,
        'team_id' => $teamId,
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

test('generates an image, saves it, decrements one credit, and returns its URL', function () {
    fakeImageDriver();

    $user = User::factory()->create(['credits' => 10]);
    $variation = createVariation($user);
    Sanctum::actingAs($user);

    $response = $this->postJson("/api/variations/{$variation->id}/generate-image");

    $response->assertCreated();
    $response->assertJsonStructure(['id', 'image_url']);

    expect($user->fresh()->credits)->toBe(9);

    $image = GeneratedImage::first();
    expect($image->status)->toBe('completed');
    expect($image->user_id)->toBe($user->id);
    expect($image->variation_id)->toBe($variation->id);
    expect($image->provider)->toBe('pollinations');
    expect($image->image_path)->not->toBeNull();

    Storage::disk('public')->assertExists($image->image_path);
});

test('rejects generation when the user has no credits left', function () {
    fakeImageDriver();

    $user = User::factory()->create(['credits' => 0]);
    $variation = createVariation($user);
    Sanctum::actingAs($user);

    $response = $this->postJson("/api/variations/{$variation->id}/generate-image");

    $response->assertStatus(402);
    expect($user->fresh()->credits)->toBe(0);
    expect(GeneratedImage::count())->toBe(0);
});

test('rejects generating an image for a variation belonging to another user', function () {
    $owner = User::factory()->create(['credits' => 10]);
    $variation = createVariation($owner);

    $intruder = User::factory()->create(['credits' => 10]);
    Sanctum::actingAs($intruder);

    $response = $this->postJson("/api/variations/{$variation->id}/generate-image");

    $response->assertStatus(403);
    expect(GeneratedImage::count())->toBe(0);
});

test('a failure calling the image provider is caught, logged as a failed row, and credits are not spent', function () {
    $this->mock(ImageGenerationManager::class, function ($mock) {
        $mock->shouldReceive('driver')->andReturn(new class implements ImageProviderInterface
        {
            public function generate(string $prompt): string
            {
                throw new ImageGenerationException('Pollinations request failed: simulated 503');
            }
        });
    });

    $user = User::factory()->create(['credits' => 10]);
    $variation = createVariation($user);
    Sanctum::actingAs($user);

    $response = $this->postJson("/api/variations/{$variation->id}/generate-image");

    $response->assertStatus(502);

    // Credits are untouched — only a successful generation should ever spend one.
    expect($user->fresh()->credits)->toBe(10);

    $image = GeneratedImage::first();
    expect($image->status)->toBe('failed');
    expect($image->error_message)->not->toBeNull();
    expect($image->image_path)->toBeNull();
});

test('spends from the active team credit pool instead of the personal balance when acting in a team context', function () {
    fakeImageDriver();

    $user = User::factory()->create(['credits' => 10]);
    $team = Team::create(['name' => 'Acme', 'owner_id' => $user->id, 'credits' => 3]);
    $user->teams()->attach($team->id, ['role' => 'owner']);
    $user->update(['current_team_id' => $team->id]);

    $variation = createVariation($user->fresh(), $team->id);
    Sanctum::actingAs($user->fresh());

    $response = $this->postJson("/api/variations/{$variation->id}/generate-image");

    $response->assertCreated();

    // The team's pool is debited, the user's personal balance is untouched.
    expect($team->fresh()->credits)->toBe(2);
    expect($user->fresh()->credits)->toBe(10);
});

test('deletes a generated image and its stored file', function () {
    fakeImageDriver();

    $user = User::factory()->create(['credits' => 10]);
    $variation = createVariation($user);
    Sanctum::actingAs($user);

    $created = $this->postJson("/api/variations/{$variation->id}/generate-image")->json();
    $image = GeneratedImage::find($created['id']);
    Storage::disk('public')->assertExists($image->image_path);

    $response = $this->deleteJson("/api/generated-images/{$image->id}");

    $response->assertOk();
    Storage::disk('public')->assertMissing($image->image_path);
    expect(GeneratedImage::find($image->id))->toBeNull();
});

test('rejects deleting another user\'s generated image', function () {
    fakeImageDriver();

    $owner = User::factory()->create(['credits' => 10]);
    $variation = createVariation($owner);
    Sanctum::actingAs($owner);
    $created = $this->postJson("/api/variations/{$variation->id}/generate-image")->json();

    $intruder = User::factory()->create();
    Sanctum::actingAs($intruder);

    $response = $this->deleteJson("/api/generated-images/{$created['id']}");

    $response->assertStatus(403);
    expect(GeneratedImage::find($created['id']))->not->toBeNull();
});

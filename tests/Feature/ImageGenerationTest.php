<?php

use App\Models\GeneratedImage;
use App\Models\Team;
use App\Models\User;
use App\Services\StableDiffusionService;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Storage::fake('public');
});

test('generates an image, saves it, decrements one credit, and returns its URL', function () {
    config(['services.stable_diffusion.fake' => true]);

    $user = User::factory()->create(['credits' => 10]);
    Sanctum::actingAs($user);

    $response = $this->postJson('/api/generate-image', [
        'prompt' => 'a watercolor fox in an autumn forest',
    ]);

    $response->assertCreated();
    $response->assertJsonStructure(['id', 'image_url']);

    expect($user->fresh()->credits)->toBe(9);

    $image = GeneratedImage::first();
    expect($image->status)->toBe('completed');
    expect($image->user_id)->toBe($user->id);
    expect($image->team_id)->toBeNull();
    expect($image->image_path)->not->toBeNull();

    Storage::disk('public')->assertExists($image->image_path);
});

test('rejects generation when the user has no credits left', function () {
    config(['services.stable_diffusion.fake' => true]);

    $user = User::factory()->create(['credits' => 0]);
    Sanctum::actingAs($user);

    $response = $this->postJson('/api/generate-image', [
        'prompt' => 'a watercolor fox in an autumn forest',
    ]);

    $response->assertStatus(402);
    expect($user->fresh()->credits)->toBe(0);
    expect(GeneratedImage::count())->toBe(0);
});

test('requires a prompt of at least 3 characters', function () {
    $user = User::factory()->create(['credits' => 10]);
    Sanctum::actingAs($user);

    $response = $this->postJson('/api/generate-image', ['prompt' => 'hi']);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors('prompt');
});

test('a failure calling Stable Diffusion is caught, logged as a failed row, and credits are not spent', function () {
    $this->mock(StableDiffusionService::class, function ($mock) {
        $mock->shouldReceive('generate')->andThrow(new \Exception('Stable Diffusion request failed: simulated 503'));
    });

    $user = User::factory()->create(['credits' => 10]);
    Sanctum::actingAs($user);

    $response = $this->postJson('/api/generate-image', [
        'prompt' => 'a watercolor fox in an autumn forest',
    ]);

    $response->assertStatus(502);

    // Credits are untouched — only a successful generation should ever spend one.
    expect($user->fresh()->credits)->toBe(10);

    $image = GeneratedImage::first();
    expect($image->status)->toBe('failed');
    expect($image->error_message)->not->toBeNull();
    expect($image->image_path)->toBeNull();
});

test('spends from the active team credit pool instead of the personal balance when acting in a team context', function () {
    config(['services.stable_diffusion.fake' => true]);

    $user = User::factory()->create(['credits' => 10]);
    $team = Team::create(['name' => 'Acme', 'owner_id' => $user->id, 'credits' => 3]);
    $user->teams()->attach($team->id, ['role' => 'owner']);
    $user->update(['current_team_id' => $team->id]);

    Sanctum::actingAs($user->fresh());

    $response = $this->postJson('/api/generate-image', [
        'prompt' => 'a watercolor fox in an autumn forest',
    ]);

    $response->assertCreated();

    // The team's pool is debited, the user's personal balance is untouched.
    expect($team->fresh()->credits)->toBe(2);
    expect($user->fresh()->credits)->toBe(10);

    expect(GeneratedImage::first()->team_id)->toBe($team->id);
});

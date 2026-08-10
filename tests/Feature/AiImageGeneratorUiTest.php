<?php

use App\Contracts\ImageProviderInterface;
use App\Models\GeneratedImage;
use App\Models\Generation;
use App\Models\User;
use App\Models\Variation;
use App\Services\ImageGeneration\ImageGenerationManager;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('public');
    config(['services.anthropic.fake' => true]);
});

function fakeUiImageDriver(): void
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

function createGeneratorVariation(User $user): Variation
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

// ── UI rendering ─────────────────────────────────────────────────────────

test('the Generator page renders the AI Image Generator section with a prompt textarea and generate button', function () {
    $user = User::factory()->create(['credits' => 10]);

    $html = Livewire::actingAs($user)->test(App\Livewire\Generator::class)->html();

    expect($html)->toContain('AI Image Generator');
    expect($html)->toContain('Describe an Image');
    expect($html)->toContain('From a Caption');
    expect($html)->toContain('Generate AI Image');
    expect($html)->toContain('/api/images/generate');
});

test('shows a clear empty state for "Generate From Caption" when no captions exist yet on the page', function () {
    $user = User::factory()->create(['credits' => 10]);

    $html = Livewire::actingAs($user)->test(App\Livewire\Generator::class)->html();

    expect($html)->toContain('No captions on this page yet');
});

test('shows a caption picker instead of the empty state once captions exist on the page', function () {
    $user = User::factory()->create(['credits' => 10]);

    $component = Livewire::actingAs($user)->test(App\Livewire\Generator::class);
    $component->set('results', [
        'instagram' => [
            'generation_id' => 1,
            'status' => 'completed',
            'variations' => [
                ['id' => 1, 'post_text' => 'A cozy fleece bathrobe post.', 'hashtags' => '#cozy', 'character_count' => 28, 'images' => []],
            ],
        ],
    ]);

    $html = $component->html();

    expect($html)->not->toContain('No captions on this page yet');
    expect($html)->toContain('A cozy fleece bathrobe post');
});

// ── availableVariations() computed property ──────────────────────────────

test('availableVariations is empty when no captions have been generated', function () {
    $user = User::factory()->create();

    $component = Livewire::actingAs($user)->test(App\Livewire\Generator::class);

    expect($component->instance()->availableVariations())->toBe([]);
});

test('availableVariations flattens single-mode results', function () {
    $user = User::factory()->create();

    $component = Livewire::actingAs($user)->test(App\Livewire\Generator::class);
    $component->set('results', [
        'instagram' => [
            'generation_id' => 1,
            'status' => 'completed',
            'variations' => [
                ['id' => 5, 'post_text' => 'First caption text here.', 'hashtags' => '#a', 'character_count' => 24, 'images' => []],
            ],
        ],
    ]);

    $available = $component->instance()->availableVariations();

    expect($available)->toHaveCount(1);
    expect($available[0]['id'])->toBe(5);
    expect($available[0]['label'])->toContain('First caption text here');
    expect($available[0]['label'])->toContain('Instagram');
});

test('availableVariations flattens bulk-mode results too, combined with single-mode', function () {
    $user = User::factory()->create();

    $component = Livewire::actingAs($user)->test(App\Livewire\Generator::class);
    $component->set('results', [
        'instagram' => ['generation_id' => 1, 'status' => 'completed', 'variations' => [
            ['id' => 1, 'post_text' => 'Single mode caption.', 'hashtags' => '', 'character_count' => 20, 'images' => []],
        ]],
    ]);
    $component->set('bulkResults', [
        ['topic' => 'topic one', 'status' => 'completed', 'error_message' => null, 'platforms' => [
            'facebook' => ['generation_id' => 2, 'status' => 'completed', 'variations' => [
                ['id' => 2, 'post_text' => 'Bulk mode caption.', 'hashtags' => '', 'character_count' => 18, 'images' => []],
            ]],
        ]],
    ]);

    $available = $component->instance()->availableVariations();

    expect(collect($available)->pluck('id')->all())->toBe([1, 2]);
});

// ── Generate From Caption reuses the existing per-caption endpoint ──────

test('Generate From Caption calls the same existing generate-image endpoint used by per-caption cards', function () {
    fakeUiImageDriver();

    $user = User::factory()->create(['credits' => 10]);
    $variation = createGeneratorVariation($user);
    Sanctum::actingAs($user);

    // This is the exact request the "From a Caption" mode's Alpine component
    // sends - proving Module 2 doesn't introduce a second image-generation path.
    $response = $this->postJson("/api/variations/{$variation->id}/generate-image");

    $response->assertCreated();
    $response->assertJsonStructure(['id', 'image_url', 'prompt', 'provider']);

    $image = GeneratedImage::first();
    expect($image->variation_id)->toBe($variation->id);
});

// ── Multiple images (backend support the gallery relies on) ─────────────

test('generating multiple standalone images creates independent rows the gallery can list', function () {
    fakeUiImageDriver();

    $user = User::factory()->create(['credits' => 10]);
    Sanctum::actingAs($user);

    $first = $this->postJson('/api/images/generate', ['prompt' => 'A red apple'])->json();
    $second = $this->postJson('/api/images/generate', ['prompt' => 'A green pear'])->json();

    expect($first['id'])->not->toBe($second['id']);
    expect(GeneratedImage::where('user_id', $user->id)->count())->toBe(2);
    expect(GeneratedImage::where('user_id', $user->id)->pluck('prompt')->all())
        ->toBe(['A red apple', 'A green pear']);
});

// ── Use for Post → attach → visible in the target caption's own gallery ─

test('an image attached via Use for Post becomes visible through the same relationship the existing per-caption gallery reads', function () {
    fakeUiImageDriver();

    $user = User::factory()->create(['credits' => 10]);
    $variation = createGeneratorVariation($user);
    Sanctum::actingAs($user);

    // Generated standalone first (the "Describe an Image" path), not tied to
    // any caption yet.
    $created = $this->postJson('/api/images/generate', ['prompt' => 'A cozy bathrobe'])->json();
    expect(GeneratedImage::find($created['id'])->variation_id)->toBeNull();

    // "Use for Post" - attach it to the caption the user picked.
    $this->patchJson("/api/generated-images/{$created['id']}/attach", [
        'variation_id' => $variation->id,
    ])->assertOk();

    // Reload the Generator with this variation in $results, exactly as it
    // would appear after $wire.$refresh() - and confirm the previously-
    // standalone image now shows up via the *existing* per-caption gallery
    // data path (Generator::refreshBatchResults()' generatedImages eager load),
    // with no new display code required.
    $variation->generation()->update(['batch_id' => 'test-batch']);
    $variation->generation->update(['status' => 'completed']);

    $component = Livewire::actingAs($user)->test(App\Livewire\Generator::class);
    $component->set('batchId', 'test-batch');
    $component->call('checkBatchStatus');

    $images = $component->get('results')['instagram']['variations'][0]['images'];
    expect(collect($images)->pluck('id')->all())->toBe([$created['id']]);
});

<?php

use App\Models\Generation;
use App\Models\User;
use App\Services\PostGeneratorService;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

test('queue connection defaults to sync so no worker process is required', function () {
    expect(config('queue.default'))->toBe('sync');
});

test('generate() returns results immediately in the same request, with no polling required', function () {
    config(['services.anthropic.fake' => true]);

    $user = User::factory()->create(['credits' => 10]);

    $component = Livewire::actingAs($user)
        ->test(\App\Livewire\Generator::class)
        ->set('topic', 'Launching our new summer collection with 20% off')
        ->set('tone', 'promotional')
        ->set('platforms', ['instagram'])
        ->call('generate');

    // No wire:poll/checkBatchStatus call in between — results must already be there.
    $component->assertSet('processingState', 'done');

    $results = $component->get('results');
    expect($results)->toHaveKey('instagram');
    expect($results['instagram']['status'])->toBe('completed');
    expect($results['instagram']['variations'])->not->toBeEmpty();
});

test('a failure during generation is caught and shown immediately, not silently stuck', function () {
    config(['services.anthropic.fake' => false]);

    // Force the real generation path to fail deterministically instead of
    // calling the live Gemini API in a test.
    $this->mock(PostGeneratorService::class, function ($mock) {
        $mock->shouldReceive('generate')->andThrow(new \Exception('AI request failed: simulated 503'));
    });

    $user = User::factory()->create(['credits' => 10]);

    $component = Livewire::actingAs($user)
        ->test(\App\Livewire\Generator::class)
        ->set('topic', 'Launching our new summer collection with 20% off')
        ->set('tone', 'promotional')
        ->set('platforms', ['instagram'])
        ->call('generate');

    $component->assertSet('processingState', 'done');

    $results = $component->get('results');
    expect($results['instagram']['status'])->toBe('failed');

    $component->assertSee('Generation failed for Instagram');
});

test('an image upload that fails to store is caught and never leaves a generation stuck pending', function () {
    // Simulate the storage write silently failing the way it can in
    // production — the "public" disk ships with 'throw' => false, so a
    // write that can't succeed returns false instead of raising an
    // exception. Point the disk root at a path that is already occupied by
    // a plain file, so the local adapter can't create a directory there.
    $blockingFile = sys_get_temp_dir().'/blocking-file-'.uniqid();
    file_put_contents($blockingFile, 'x');

    config([
        'filesystems.disks.public.root' => $blockingFile,
        'filesystems.disks.public.throw' => false,
    ]);

    $user = User::factory()->create(['credits' => 10]);

    try {
        $component = Livewire::actingAs($user)
            ->test(\App\Livewire\Generator::class)
            ->set('image', UploadedFile::fake()->create('product.jpg', 50, 'image/jpeg'))
            ->set('tone', 'promotional')
            ->set('platforms', ['instagram'])
            ->call('generate');
    } finally {
        @unlink($blockingFile);
    }

    // No batch/results were ever populated, since the image failed to store
    // before any Generation row could even be created — the UI must not be
    // left hanging on "processing" forever with nothing to show for it.
    $component->assertSet('processingState', 'idle');
    $component->assertSet('errorMessage', fn ($value) => $value !== '');

    // No row anywhere should be left at "pending" as a result of this.
    expect(Generation::where('status', 'pending')->count())->toBe(0);
});

test('a generation stuck pending/processing past the timeout is self-healed to failed on next view', function () {
    $user = User::factory()->create(['credits' => 10]);

    $stuck = Generation::create([
        'user_id' => $user->id,
        'batch_id' => (string) \Illuminate\Support\Str::uuid(),
        'status' => 'processing',
        'topic' => 'Old stuck generation',
        'tone' => 'casual',
        'platform' => 'instagram',
    ]);

    $stuck->forceFill(['updated_at' => now()->subMinutes(10)])->saveQuietly();

    Generation::reapStale();

    expect($stuck->fresh()->status)->toBe('failed');
    expect($stuck->fresh()->error_message)->not->toBeNull();
});

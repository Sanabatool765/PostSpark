<?php

use App\Models\User;
use App\Services\PostGeneratorService;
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

<?php

use App\Models\Generation;
use App\Models\User;
use App\Services\PostGeneratorService;
use Livewire\Livewire;

test('bulk generate processes every topic and reports success counts', function () {
    config(['services.anthropic.fake' => true]);

    $user = User::factory()->create(['credits' => 10]);

    $component = Livewire::actingAs($user)
        ->test(\App\Livewire\Generator::class)
        ->set('bulkMode', true)
        ->set('bulkTopics', ['Summer sale announcement', 'New product launch', 'Customer testimonial spotlight'])
        ->set('tone', 'promotional')
        ->set('platforms', ['instagram'])
        ->call('startBulkGenerate');

    $component->assertSet('bulkProcessingState', 'processing');
    expect($component->get('bulkResults'))->toHaveCount(3);

    // Drive the sequential per-topic processing the same way the Alpine loop
    // in the view does — one processBulkTopic() call per topic.
    foreach (range(0, 2) as $i) {
        $component->call('processBulkTopic');
    }

    $component->assertSet('bulkProcessingState', 'done');
    $component->assertSet('bulkSuccessCount', 3);
    $component->assertSet('bulkFailedCount', 0);
    $component->assertSet('bulkSkippedCount', 0);

    $results = $component->get('bulkResults');
    foreach ($results as $row) {
        expect($row['status'])->toBe('completed');
        expect($row['platforms']['instagram']['variations'])->not->toBeEmpty();
    }

    // All rows from the batch share one batch_id and 3 credits were spent (1 per topic/platform).
    $batchId = $component->get('bulkBatchId');
    expect(Generation::where('batch_id', $batchId)->count())->toBe(3);
    expect($user->fresh()->credits)->toBe(7);
});

test('bulk generate skips topics once credits run out and reports how many were skipped', function () {
    config(['services.anthropic.fake' => true]);

    $user = User::factory()->create(['credits' => 2]);

    $component = Livewire::actingAs($user)
        ->test(\App\Livewire\Generator::class)
        ->set('bulkMode', true)
        ->set('bulkTopics', ['Topic one', 'Topic two', 'Topic three'])
        ->set('tone', 'promotional')
        ->set('platforms', ['instagram'])
        ->call('startBulkGenerate');

    foreach (range(0, 2) as $i) {
        $component->call('processBulkTopic');
    }

    $component->assertSet('bulkProcessingState', 'done');
    $component->assertSet('bulkSuccessCount', 2);
    $component->assertSet('bulkSkippedCount', 1);

    $results = $component->get('bulkResults');
    expect($results[2]['status'])->toBe('skipped');
    expect($user->fresh()->credits)->toBe(0);
});

test('one failing topic does not stop the rest of the batch', function () {
    config(['services.anthropic.fake' => false]);

    $call = 0;
    $this->mock(PostGeneratorService::class, function ($mock) use (&$call) {
        $mock->shouldReceive('generate')->andReturnUsing(function () use (&$call) {
            $call++;
            if ($call === 2) {
                throw new \Exception('AI request failed: simulated failure');
            }

            return [[
                'post_text' => 'Generated text',
                'hashtags' => '#test',
                'character_count' => 14,
            ]];
        });
    });

    $user = User::factory()->create(['credits' => 10]);

    $component = Livewire::actingAs($user)
        ->test(\App\Livewire\Generator::class)
        ->set('bulkMode', true)
        ->set('bulkTopics', ['Topic one', 'Topic two', 'Topic three'])
        ->set('tone', 'promotional')
        ->set('platforms', ['instagram'])
        ->call('startBulkGenerate');

    foreach (range(0, 2) as $i) {
        $component->call('processBulkTopic');
    }

    $component->assertSet('bulkProcessingState', 'done');
    $component->assertSet('bulkSuccessCount', 2);
    $component->assertSet('bulkFailedCount', 1);

    $results = $component->get('bulkResults');
    expect($results[0]['status'])->toBe('completed');
    expect($results[1]['status'])->toBe('failed');
    expect($results[2]['status'])->toBe('completed');
});

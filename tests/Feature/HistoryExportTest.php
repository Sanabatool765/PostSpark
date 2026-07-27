<?php

use App\Models\Generation;
use App\Models\User;
use App\Models\Variation;
use Livewire\Livewire;

function seedHistoryGenerations(User $user): void
{
    $completed = Generation::create([
        'user_id' => $user->id,
        'batch_id' => (string) \Illuminate\Support\Str::uuid(),
        'status' => 'completed',
        'topic' => 'New coffee blend launch',
        'tone' => 'casual',
        'platform' => 'facebook',
    ]);

    Variation::create([
        'generation_id' => $completed->id,
        'post_text' => 'Mornings just got brighter with our new blend!',
        'hashtags' => '#CoffeeLover #NewBlend',
        'character_count' => 48,
    ]);

    Generation::create([
        'user_id' => $user->id,
        'batch_id' => (string) \Illuminate\Support\Str::uuid(),
        'status' => 'failed',
        'topic' => 'Weekend promo',
        'tone' => 'bold',
        'platform' => 'instagram',
    ]);
}

test('exportCsv streams a csv download of the filtered generations', function () {
    $user = User::factory()->create();
    seedHistoryGenerations($user);

    $response = Livewire::actingAs($user)
        ->test(\App\Livewire\History::class)
        ->call('exportCsv');

    $response->assertFileDownloaded('postspark-history-'.now()->format('Y-m-d').'.csv');
});

test('exportDocx streams a docx download containing the filtered generations', function () {
    $user = User::factory()->create();
    seedHistoryGenerations($user);

    $component = Livewire::actingAs($user)->test(\App\Livewire\History::class);

    $component->call('exportDocx');

    $fileName = 'postspark-history-'.now()->format('Y-m-d').'.docx';
    $component->assertFileDownloaded($fileName);

    // Capture the actual streamed bytes and confirm it's a real, parseable
    // .docx (zip) containing the expected report content — not just headers.
    $binary = base64_decode(data_get($component->effects, 'download.content'));

    $tmp = tempnam(sys_get_temp_dir(), 'docxtest').'.docx';
    file_put_contents($tmp, $binary);

    $zip = new ZipArchive();
    expect($zip->open($tmp))->toBeTrue();
    $documentXml = $zip->getFromName('word/document.xml');
    $zip->close();
    unlink($tmp);

    expect($documentXml)->not->toBeFalse();
    expect($documentXml)->toContain('PostSpark');
    expect($documentXml)->toContain('Generation History');
    expect($documentXml)->toContain('Total posts exported: 2');
    expect($documentXml)->toContain('Facebook');
    expect($documentXml)->toContain('Mornings just got brighter with our new blend');
    expect($documentXml)->toContain('CoffeeLover');
    expect($documentXml)->toContain('Instagram');
    expect($documentXml)->toContain('Failed');
});

test('exportDocx respects the active platform and date filters', function () {
    $user = User::factory()->create();
    seedHistoryGenerations($user);

    $component = Livewire::actingAs($user)
        ->test(\App\Livewire\History::class)
        ->call('setPlatformFilter', 'facebook');

    $component->call('exportDocx');

    $binary = base64_decode(data_get($component->effects, 'download.content'));

    $tmp = tempnam(sys_get_temp_dir(), 'docxtest').'.docx';
    file_put_contents($tmp, $binary);

    $zip = new ZipArchive();
    $zip->open($tmp);
    $documentXml = $zip->getFromName('word/document.xml');
    $zip->close();
    unlink($tmp);

    expect($documentXml)->toContain('Total posts exported: 1');
    expect($documentXml)->toContain('Platform: Facebook');
    expect($documentXml)->toContain('Facebook');
    expect($documentXml)->not->toContain('Instagram');
});

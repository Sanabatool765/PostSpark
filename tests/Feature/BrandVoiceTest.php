<?php

use App\Models\BrandVoice;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

test('a user can create a brand voice and it only shows for them', function () {
    $owner = User::factory()->create(['credits' => 50]);
    $other = User::factory()->create(['credits' => 50]);

    Livewire::actingAs($owner)
        ->test(\App\Livewire\BrandVoices::class)
        ->call('openForm')
        ->set('name', 'Playful & Direct')
        ->set('description', 'Our default social voice')
        ->set('personalityTraits', ['Witty', 'Confident'])
        ->set('thingsToAvoid', 'Corporate jargon')
        ->set('samplePosts', ['Our new drop just landed — no fluff, just heat.', ''])
        ->call('save')
        ->assertHasNoErrors()
        ->assertSee('Playful & Direct');

    $voice = BrandVoice::where('name', 'Playful & Direct')->first();
    expect($voice)->not->toBeNull();
    expect($voice->user_id)->toBe($owner->id);
    expect($voice->team_id)->toBeNull();
    expect($voice->personality_traits)->toBe('Witty, Confident');
    expect($voice->things_to_avoid)->toBe('Corporate jargon');
    expect($voice->sample_posts)->toBe(['Our new drop just landed — no fluff, just heat.']);
    expect($voice->is_active)->toBeFalse();

    $this->actingAs($owner)
        ->get(route('brand-voice'))
        ->assertSee('Playful & Direct');

    $this->actingAs($other)
        ->get(route('brand-voice'))
        ->assertDontSee('Playful & Direct');
});

test('creating a brand voice requires at least one personality trait', function () {
    $user = User::factory()->create(['credits' => 50]);

    Livewire::actingAs($user)
        ->test(\App\Livewire\BrandVoices::class)
        ->call('openForm')
        ->set('name', 'No Traits')
        ->set('personalityTraits', [])
        ->call('save')
        ->assertHasErrors(['personalityTraits']);

    expect(BrandVoice::where('name', 'No Traits')->exists())->toBeFalse();
});

test('setting a brand voice active deactivates any other active voice in the same context', function () {
    $user = User::factory()->create(['credits' => 50]);

    $first = BrandVoice::create([
        'user_id' => $user->id,
        'name' => 'Voice One',
        'personality_traits' => 'Bold',
        'is_active' => true,
    ]);

    $second = BrandVoice::create([
        'user_id' => $user->id,
        'name' => 'Voice Two',
        'personality_traits' => 'Calm',
        'is_active' => false,
    ]);

    Livewire::actingAs($user)
        ->test(\App\Livewire\BrandVoices::class)
        ->call('setActive', $second->id);

    expect($first->fresh()->is_active)->toBeFalse();
    expect($second->fresh()->is_active)->toBeTrue();
});

test('a user can only manage their own brand voice', function () {
    $owner = User::factory()->create(['credits' => 50]);
    $other = User::factory()->create(['credits' => 50]);

    $voice = BrandVoice::create([
        'user_id' => $owner->id,
        'name' => 'Owner Only Voice',
        'personality_traits' => 'Bold',
        'is_active' => false,
    ]);

    Livewire::actingAs($other)
        ->test(\App\Livewire\BrandVoices::class)
        ->call('setActive', $voice->id);

    expect($voice->fresh()->is_active)->toBeFalse();

    Livewire::actingAs($other)->test(\App\Livewire\BrandVoices::class)->call('delete', $voice->id);
    expect(BrandVoice::find($voice->id))->not->toBeNull();

    Livewire::actingAs($owner)->test(\App\Livewire\BrandVoices::class)->call('delete', $voice->id);
    expect(BrandVoice::find($voice->id))->toBeNull();
});

test('generation with an active brand voice sends its traits, avoids, and sample posts to the AI prompt', function () {
    config(['services.anthropic.fake' => false]);

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [[
                'content' => ['parts' => [[
                    'text' => json_encode(['variations' => [
                        ['post_text' => 'Generated on-brand text', 'hashtags' => '#brand'],
                    ]]),
                ]]],
            ]],
        ], 200),
    ]);

    $user = User::factory()->create(['credits' => 10]);

    BrandVoice::create([
        'user_id' => $user->id,
        'name' => 'Playful & Direct',
        'personality_traits' => 'Witty, confident, no corporate jargon',
        'things_to_avoid' => 'Exclamation-point overload',
        'sample_posts' => ['Our new drop just landed — no fluff, just heat.'],
        'is_active' => true,
    ]);

    Livewire::actingAs($user)
        ->test(\App\Livewire\Generator::class)
        ->set('topic', 'Launching our new summer collection with 20% off')
        ->set('tone', 'promotional')
        ->set('platforms', ['instagram'])
        ->call('generate');

    Http::assertSent(function ($request) {
        $prompt = $request->data()['contents'][0]['parts'][0]['text'] ?? '';

        return str_contains($prompt, 'Witty, confident, no corporate jargon')
            && str_contains($prompt, 'Exclamation-point overload')
            && str_contains($prompt, 'Our new drop just landed — no fluff, just heat.')
            && str_contains($prompt, 'Tone: promotional');
    });
});

test('generation with no active brand voice behaves exactly as before (no regression)', function () {
    config(['services.anthropic.fake' => false]);

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [[
                'content' => ['parts' => [[
                    'text' => json_encode(['variations' => [
                        ['post_text' => 'Generic generated text', 'hashtags' => '#generic'],
                    ]]),
                ]]],
            ]],
        ], 200),
    ]);

    $user = User::factory()->create(['credits' => 10]);

    // An active brand voice belonging to someone else must never leak in.
    $other = User::factory()->create(['credits' => 10]);
    BrandVoice::create([
        'user_id' => $other->id,
        'name' => 'Someone Else\'s Voice',
        'personality_traits' => 'Should never appear',
        'is_active' => true,
    ]);

    $component = Livewire::actingAs($user)
        ->test(\App\Livewire\Generator::class)
        ->set('topic', 'Launching our new summer collection with 20% off')
        ->set('tone', 'promotional')
        ->set('platforms', ['instagram'])
        ->call('generate');

    $component->assertSet('processingState', 'done');
    $component->assertDontSee('Brand Voice:');

    Http::assertSent(function ($request) {
        $prompt = $request->data()['contents'][0]['parts'][0]['text'] ?? '';

        return ! str_contains($prompt, 'Brand voice guidance')
            && ! str_contains($prompt, 'Should never appear');
    });
});

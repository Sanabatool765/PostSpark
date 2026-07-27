<?php

use App\Models\SavedPost;
use App\Models\User;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

test('calendar page renders the current month for an authenticated user', function () {
    $user = User::factory()->create(['credits' => 50]);

    $this->actingAs($user)
        ->get(route('calendar'))
        ->assertOk()
        ->assertSee('Calendar')
        ->assertSee(now()->format('F Y'));
});

test('a scheduled post appears on its date and can be found via month navigation', function () {
    $user = User::factory()->create(['credits' => 50]);

    $nextMonth = now()->addMonthNoOverflow();

    SavedPost::create([
        'user_id' => $user->id,
        'post_text' => 'Scheduled announcement post',
        'hashtags' => '#launch',
        'tone' => 'promotional',
        'platform' => 'instagram',
        'scheduled_at' => $nextMonth->copy()->setDay(min(15, $nextMonth->daysInMonth))->setTime(10, 0),
        'status' => 'scheduled',
    ]);

    // Chips truncate long captions, so assert a prefix that survives truncation.
    Livewire::actingAs($user)
        ->test(\App\Livewire\Calendar::class)
        ->assertDontSee('Scheduled announ')
        ->call('nextMonth')
        ->assertSee('Scheduled announ');
});

test('selecting a date opens the day detail panel with that post', function () {
    $user = User::factory()->create(['credits' => 50]);
    $date = now()->addDays(3);

    SavedPost::create([
        'user_id' => $user->id,
        'post_text' => 'Day panel test post',
        'hashtags' => '#test',
        'tone' => 'casual',
        'platform' => 'twitter',
        'scheduled_at' => $date->copy()->setTime(9, 0),
        'status' => 'scheduled',
    ]);

    Livewire::actingAs($user)
        ->test(\App\Livewire\Calendar::class)
        ->call('selectDate', $date->format('Y-m-d'))
        ->assertSee('Day panel test post')
        ->assertSee('Twitter');
});

test('the full schedule flow moves a saved post from draft to scheduled', function () {
    $user = User::factory()->create(['credits' => 50]);

    $post = SavedPost::create([
        'user_id' => $user->id,
        'post_text' => 'Unscheduled draft post',
        'hashtags' => '#draft',
        'tone' => 'friendly',
        'platform' => 'facebook',
        'status' => 'draft',
    ]);

    $scheduleAt = now()->addDay()->format('Y-m-d\TH:i');

    Livewire::actingAs($user)
        ->test(\App\Livewire\Calendar::class)
        ->call('openScheduleModal')
        ->call('chooseSavedPostsSource')
        ->call('pickPost', $post->id)
        ->set('scheduleDate', $scheduleAt)
        ->call('confirmSchedule')
        ->assertHasNoErrors();

    $post->refresh();
    expect($post->status)->toBe('scheduled');
    expect($post->scheduled_at)->not->toBeNull();
});

test('unscheduling a post clears scheduled_at and resets status to draft', function () {
    $user = User::factory()->create(['credits' => 50]);

    $post = SavedPost::create([
        'user_id' => $user->id,
        'post_text' => 'To be unscheduled',
        'hashtags' => '#x',
        'tone' => 'casual',
        'platform' => 'linkedin',
        'scheduled_at' => now()->addDay(),
        'status' => 'scheduled',
    ]);

    Livewire::actingAs($user)
        ->test(\App\Livewire\Calendar::class)
        ->call('unschedulePost', $post->id);

    $post->refresh();
    expect($post->status)->toBe('draft');
    expect($post->scheduled_at)->toBeNull();
});

test('editing a scheduled post updates its text', function () {
    $user = User::factory()->create(['credits' => 50]);

    $post = SavedPost::create([
        'user_id' => $user->id,
        'post_text' => 'Original text',
        'hashtags' => '#x',
        'tone' => 'casual',
        'platform' => 'linkedin',
        'scheduled_at' => now()->addDay(),
        'status' => 'scheduled',
    ]);

    Livewire::actingAs($user)
        ->test(\App\Livewire\Calendar::class)
        ->call('startEditPost', $post->id)
        ->set('editText', 'Updated text')
        ->call('saveEditPost');

    expect($post->refresh()->post_text)->toBe('Updated text');
});

test('a user cannot see, schedule, unschedule, or edit another user\'s saved posts', function () {
    $owner = User::factory()->create(['credits' => 50]);
    $intruder = User::factory()->create(['credits' => 50]);

    $post = SavedPost::create([
        'user_id' => $owner->id,
        'post_text' => 'Private post',
        'hashtags' => '#private',
        'tone' => 'casual',
        'platform' => 'instagram',
        'status' => 'draft',
    ]);

    $component = Livewire::actingAs($intruder)->test(\App\Livewire\Calendar::class);

    // Can't pick it in the schedule modal's saved-posts list
    $component->call('openScheduleModal')->call('chooseSavedPostsSource')->assertDontSee('Private post');

    // Can't unschedule or edit it
    $component->call('unschedulePost', $post->id);
    $component->call('startEditPost', $post->id)->set('editText', 'Hacked')->call('saveEditPost');

    $post->refresh();
    expect($post->post_text)->toBe('Private post');
    expect($post->status)->toBe('draft');
});

test('exporting a post streams a text file with the caption and hashtags', function () {
    $user = User::factory()->create(['credits' => 50]);

    $post = SavedPost::create([
        'user_id' => $user->id,
        'post_text' => 'Exportable caption',
        'hashtags' => '#export',
        'tone' => 'casual',
        'platform' => 'facebook',
        'status' => 'draft',
    ]);

    $response = Livewire::actingAs($user)
        ->test(\App\Livewire\Calendar::class)
        ->call('exportPost', $post->id);

    $response->assertFileDownloaded('postspark-post-'.$post->id.'.txt');
});

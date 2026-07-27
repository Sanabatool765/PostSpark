<?php

use App\Models\Generation;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;

test('an admin can remove another user, soft-deleting their account', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $target = User::factory()->create(['name' => 'Target User']);

    Livewire::actingAs($admin)
        ->test(\App\Livewire\Admin\Users::class)
        ->call('confirmRemove', $target->id)
        ->assertSet('removingUserId', $target->id)
        ->assertSet('removingUserName', 'Target User')
        ->call('removeUser')
        ->assertSet('removingUserId', null)
        ->assertSet('successMessage', 'Target User has been removed.');

    expect(User::find($target->id))->toBeNull(); // excluded by the SoftDeletes scope

    $trashed = User::withTrashed()->find($target->id);
    expect($trashed)->not->toBeNull(); // still recoverable
    expect($trashed->deleted_at)->not->toBeNull();
});

test('removed users disappear from the admin users list immediately', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $target = User::factory()->create(['name' => 'Ghost User']);

    $component = Livewire::actingAs($admin)->test(\App\Livewire\Admin\Users::class);

    $component->assertSee('Ghost User')->assertSee($target->email);

    $component->call('confirmRemove', $target->id)->call('removeUser');

    // Check the email (not the name) — the success flash message itself
    // legitimately contains "Ghost User has been removed.".
    $component->assertDontSee($target->email);
});

test('an admin cannot remove their own account, even by calling the method directly', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $component = Livewire::actingAs($admin)->test(\App\Livewire\Admin\Users::class);

    // The button is hidden for the admin's own row.
    $component->assertDontSeeHtml('wire:click="confirmRemove('.$admin->id.')"');

    // And the guard holds even if called directly (e.g. a crafted request).
    $component->call('confirmRemove', $admin->id)->assertSet('removingUserId', null);

    $component->set('removingUserId', $admin->id)->call('removeUser');

    expect(User::find($admin->id))->not->toBeNull();
});

test('a removed user can no longer log in', function () {
    $user = User::factory()->create(['password' => bcrypt('secret-password')]);

    $user->delete();

    $attempt = Auth::attempt(['email' => $user->email, 'password' => 'secret-password']);

    expect($attempt)->toBeFalse();
});

test('a removed user\'s historical generations survive and degrade gracefully', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $target = User::factory()->create(['name' => 'Author User']);

    $generation = Generation::create([
        'user_id' => $target->id,
        'batch_id' => (string) \Illuminate\Support\Str::uuid(),
        'status' => 'completed',
        'topic' => 'A historical post',
        'tone' => 'casual',
        'platform' => 'instagram',
    ]);

    Livewire::actingAs($admin)
        ->test(\App\Livewire\Admin\Users::class)
        ->call('confirmRemove', $target->id)
        ->call('removeUser');

    expect(Generation::find($generation->id))->not->toBeNull();
    expect($generation->fresh()->user)->toBeNull(); // scoped out, not an error

    $this->actingAs($admin)
        ->get(route('admin.generations'))
        ->assertOk()
        ->assertSee('Deleted user');
});

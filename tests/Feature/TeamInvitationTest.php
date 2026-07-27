<?php

use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

test('inviting an existing user creates an email/token-based pending invitation', function () {
    Mail::fake();

    $owner = User::factory()->create();
    $team = Team::create(['name' => 'Rocket Squad', 'owner_id' => $owner->id]);
    $team->members()->attach($owner->id, ['role' => 'owner']);

    $invitee = User::factory()->create(['email' => 'invitee@example.com']);

    Livewire::actingAs($owner)
        ->test(\App\Livewire\Teams\Show::class, ['team' => $team])
        ->set('inviteEmail', 'invitee@example.com')
        ->call('invite')
        ->assertHasNoErrors();

    $invitation = TeamInvitation::where('team_id', $team->id)->where('email', 'invitee@example.com')->first();

    expect($invitation)->not->toBeNull();
    expect($invitation->status)->toBe('pending');
    expect($invitation->role)->toBe('member');
    expect($invitation->token)->not->toBeEmpty();
    // Teams\Show::invite() still only supports already-registered invitees for
    // now (the not-yet-registered / auto-join-after-signup flow is next phase),
    // so user_id is set immediately here rather than staying null until accept.
    expect($invitation->user_id)->toBe($invitee->id);
});

test('a pending invitation shows up for the invitee via email match, not just user_id', function () {
    $owner = User::factory()->create();
    $team = Team::create(['name' => 'Rocket Squad', 'owner_id' => $owner->id]);
    $invitee = User::factory()->create(['email' => 'invitee@example.com']);

    // Simulate an invite sent before the invitee had an account: user_id null.
    TeamInvitation::create([
        'team_id' => $team->id,
        'email' => 'invitee@example.com',
        'role' => 'admin',
        'invited_by' => $owner->id,
    ]);

    $pending = $invitee->fresh()->pendingInvitations;

    expect($pending)->toHaveCount(1);
    expect($pending->first()->role)->toBe('admin');
});

test('accepting an invitation attaches the assigned role and marks it accepted', function () {
    $owner = User::factory()->create();
    $team = Team::create(['name' => 'Rocket Squad', 'owner_id' => $owner->id]);
    $invitee = User::factory()->create(['email' => 'invitee@example.com']);

    $invitation = TeamInvitation::create([
        'team_id' => $team->id,
        'email' => 'invitee@example.com',
        'role' => 'admin',
        'invited_by' => $owner->id,
    ]);

    Livewire::actingAs($invitee)
        ->test(\App\Livewire\Dashboard::class)
        ->call('acceptInvitation', $invitation->id);

    expect($team->fresh()->members->contains('id', $invitee->id))->toBeTrue();
    expect($invitee->roleIn($team->fresh()))->toBe('admin');

    $invitation->refresh();
    expect($invitation->status)->toBe('accepted');
    expect($invitation->user_id)->toBe($invitee->id);
});

test('declining an invitation removes it without joining the team', function () {
    $owner = User::factory()->create();
    $team = Team::create(['name' => 'Rocket Squad', 'owner_id' => $owner->id]);
    $invitee = User::factory()->create(['email' => 'invitee@example.com']);

    $invitation = TeamInvitation::create([
        'team_id' => $team->id,
        'email' => 'invitee@example.com',
        'invited_by' => $owner->id,
    ]);

    Livewire::actingAs($invitee)
        ->test(\App\Livewire\Dashboard::class)
        ->call('declineInvitation', $invitation->id);

    expect(TeamInvitation::find($invitation->id))->toBeNull();
    expect($team->fresh()->members->contains('id', $invitee->id))->toBeFalse();
});

test('a user cannot accept another user\'s invitation by guessing its id', function () {
    $owner = User::factory()->create();
    $team = Team::create(['name' => 'Rocket Squad', 'owner_id' => $owner->id]);
    $invitee = User::factory()->create(['email' => 'invitee@example.com']);
    $intruder = User::factory()->create(['email' => 'intruder@example.com']);

    $invitation = TeamInvitation::create([
        'team_id' => $team->id,
        'email' => 'invitee@example.com',
        'invited_by' => $owner->id,
    ]);

    Livewire::actingAs($intruder)
        ->test(\App\Livewire\Dashboard::class)
        ->call('acceptInvitation', $invitation->id);

    expect($team->fresh()->members->contains('id', $intruder->id))->toBeFalse();
    expect($invitation->fresh()->status)->toBe('pending');
});

test('inviting the same pending email twice is rejected with a friendly message, not a database error', function () {
    $owner = User::factory()->create();
    $team = Team::create(['name' => 'Rocket Squad', 'owner_id' => $owner->id]);
    $team->members()->attach($owner->id, ['role' => 'owner']);
    User::factory()->create(['email' => 'invitee@example.com']);

    $component = Livewire::actingAs($owner)->test(\App\Livewire\Teams\Show::class, ['team' => $team]);

    $component->set('inviteEmail', 'invitee@example.com')->call('invite');
    $component->set('inviteEmail', 'invitee@example.com')->call('invite');

    expect(TeamInvitation::where('team_id', $team->id)->where('email', 'invitee@example.com')->count())->toBe(1);
    expect($component->get('inviteMessageType'))->toBe('error');
});

test('an invitation past 7 days is treated as expired', function () {
    $owner = User::factory()->create();
    $team = Team::create(['name' => 'Rocket Squad', 'owner_id' => $owner->id]);

    $invitation = TeamInvitation::create([
        'team_id' => $team->id,
        'email' => 'invitee@example.com',
        'invited_by' => $owner->id,
    ]);

    $invitation->created_at = now()->subDays(8);
    $invitation->save();

    expect($invitation->fresh()->isExpired())->toBeTrue();
    expect($invitation->fresh()->isPending())->toBeFalse();
});

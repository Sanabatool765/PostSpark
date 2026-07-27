<?php

use App\Models\Generation;
use App\Models\Team;
use App\Models\User;
use App\Notifications\LowCreditsWarning;
use App\Notifications\RoleChanged;
use App\Notifications\TeamInvitationReceived;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

// ===== 1. Team invitation notification =====

test('sending a team invite creates an in-app notification for an existing invitee', function () {
    Mail::fake();

    $owner = User::factory()->create();
    $team = Team::create(['name' => 'Rocket Squad', 'owner_id' => $owner->id]);
    $team->members()->attach($owner->id, ['role' => 'owner']);

    $invitee = User::factory()->create(['name' => 'Jamie Invitee', 'email' => 'jamie@example.com']);

    Livewire::actingAs($owner)
        ->test(\App\Livewire\Teams\Show::class, ['team' => $team])
        ->set('inviteEmail', 'jamie@example.com')
        ->call('invite');

    expect($invitee->fresh()->unreadNotifications)->toHaveCount(1);

    $notification = $invitee->fresh()->unreadNotifications->first();
    expect($notification->type)->toBe(TeamInvitationReceived::class);
    expect($notification->data['icon'])->toBe('team');
    expect($notification->data['message'])->toContain($owner->name)
        ->toContain('Rocket Squad')
        ->toContain('Member');
    expect($notification->data['url'])->toBe(route('dashboard'));
});

test('the bell dropdown shows the invite notification and the unread dot', function () {
    Mail::fake();

    $owner = User::factory()->create();
    $team = Team::create(['name' => 'Rocket Squad', 'owner_id' => $owner->id]);
    $team->members()->attach($owner->id, ['role' => 'owner']);
    $invitee = User::factory()->create(['email' => 'jamie@example.com']);

    Livewire::actingAs($owner)
        ->test(\App\Livewire\Teams\Show::class, ['team' => $team])
        ->set('inviteEmail', 'jamie@example.com')
        ->call('invite');

    $this->actingAs($invitee)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Rocket Squad')
        ->assertSee('bg-red-500'); // the unread dot on the bell
});

test('accepting an invitation marks its notification read', function () {
    Mail::fake();

    $owner = User::factory()->create();
    $team = Team::create(['name' => 'Rocket Squad', 'owner_id' => $owner->id]);
    $team->members()->attach($owner->id, ['role' => 'owner']);
    $invitee = User::factory()->create(['email' => 'jamie@example.com']);

    Livewire::actingAs($owner)
        ->test(\App\Livewire\Teams\Show::class, ['team' => $team])
        ->set('inviteEmail', 'jamie@example.com')
        ->call('invite');

    $invitation = $team->invitations()->first();

    Livewire::actingAs($invitee)
        ->test(\App\Livewire\Dashboard::class)
        ->call('acceptInvitation', $invitation->id);

    expect($invitee->fresh()->unreadNotifications)->toHaveCount(0);
    expect($invitee->fresh()->notifications)->toHaveCount(1);
});

// ===== 2. Role change notifications =====

test('changing a team member\'s role notifies them', function () {
    $owner = User::factory()->create();
    $team = Team::create(['name' => 'Rocket Squad', 'owner_id' => $owner->id]);
    $member = User::factory()->create();
    $team->members()->attach($owner->id, ['role' => 'owner']);
    $team->members()->attach($member->id, ['role' => 'member']);

    Livewire::actingAs($owner)
        ->test(\App\Livewire\Teams\Show::class, ['team' => $team])
        ->call('updateRole', $member->id, 'admin');

    $notification = $member->fresh()->unreadNotifications->first();
    expect($notification->type)->toBe(RoleChanged::class);
    expect($notification->data['icon'])->toBe('role');
    expect($notification->data['message'])->toBe('Your role in Rocket Squad is now Admin.');
    expect($notification->data['url'])->toBeNull();

    expect($member->fresh()->roleIn($team->fresh()))->toBe('admin');
});

test('a team admin (not just the owner) can change another member\'s role', function () {
    $owner = User::factory()->create();
    $team = Team::create(['name' => 'Rocket Squad', 'owner_id' => $owner->id]);
    $admin = User::factory()->create();
    $member = User::factory()->create();
    $team->members()->attach($owner->id, ['role' => 'owner']);
    $team->members()->attach($admin->id, ['role' => 'admin']);
    $team->members()->attach($member->id, ['role' => 'member']);

    Livewire::actingAs($admin)
        ->test(\App\Livewire\Teams\Show::class, ['team' => $team])
        ->call('updateRole', $member->id, 'admin');

    expect($member->fresh()->roleIn($team->fresh()))->toBe('admin');
});

test('a plain member cannot change anyone\'s role', function () {
    $owner = User::factory()->create();
    $team = Team::create(['name' => 'Rocket Squad', 'owner_id' => $owner->id]);
    $memberA = User::factory()->create();
    $memberB = User::factory()->create();
    $team->members()->attach($owner->id, ['role' => 'owner']);
    $team->members()->attach($memberA->id, ['role' => 'member']);
    $team->members()->attach($memberB->id, ['role' => 'member']);

    Livewire::actingAs($memberA)
        ->test(\App\Livewire\Teams\Show::class, ['team' => $team])
        ->call('updateRole', $memberB->id, 'admin')
        ->assertStatus(403);
});

test('promoting a user to platform admin notifies them', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $target = User::factory()->create(['is_admin' => false]);

    Livewire::actingAs($admin)
        ->test(\App\Livewire\Admin\Users::class)
        ->call('toggleAdmin', $target->id);

    $notification = $target->fresh()->unreadNotifications->first();
    expect($notification->type)->toBe(RoleChanged::class);
    expect($notification->data['message'])->toBe("You've been granted Admin access to PostSpark.");
});

test('demoting a platform admin notifies them', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $target = User::factory()->create(['is_admin' => true]);

    Livewire::actingAs($admin)
        ->test(\App\Livewire\Admin\Users::class)
        ->call('toggleAdmin', $target->id);

    $notification = $target->fresh()->unreadNotifications->first();
    expect($notification->data['message'])->toBe('Your Admin access to PostSpark has been removed.');
});

// ===== 3. Low credits warning =====

test('generating a post that drops credits below the threshold fires a warning once', function () {
    config(['services.anthropic.fake' => true, 'postspark.low_credit_threshold' => 10]);

    $user = User::factory()->create(['credits' => 10]); // will drop to 9 after this generation

    Livewire::actingAs($user)
        ->test(\App\Livewire\Generator::class)
        ->set('topic', 'Launching our new summer collection with 20% off')
        ->set('tone', 'promotional')
        ->set('platforms', ['instagram'])
        ->call('generate');

    $user->refresh();
    expect($user->credits)->toBe(9);
    expect($user->unreadNotifications)->toHaveCount(1);

    $notification = $user->unreadNotifications->first();
    expect($notification->type)->toBe(LowCreditsWarning::class);
    expect($notification->data['icon'])->toBe('credits');
    expect($notification->data['message'])->toBe("You're running low on credits — 9 remaining. Upgrade your plan to keep generating.");
    expect($notification->data['url'])->toBe(route('buy-credits'));
    expect($user->low_credits_notified_at)->not->toBeNull();
});

test('the low credits warning does not repeat on every generation while still below threshold', function () {
    config(['services.anthropic.fake' => true, 'postspark.low_credit_threshold' => 10]);

    $user = User::factory()->create(['credits' => 9]);

    Livewire::actingAs($user)->test(\App\Livewire\Generator::class)
        ->set('topic', 'First post to drop credits further')
        ->set('tone', 'promotional')->set('platforms', ['instagram'])->call('generate');

    Livewire::actingAs($user)->test(\App\Livewire\Generator::class)
        ->set('topic', 'Second post, still below threshold')
        ->set('tone', 'promotional')->set('platforms', ['instagram'])->call('generate');

    expect($user->fresh()->credits)->toBe(7);
    expect($user->fresh()->unreadNotifications)->toHaveCount(1);
});

test('topping credits back up above the threshold resets the flag so the warning can fire again', function () {
    config(['services.anthropic.fake' => true, 'postspark.low_credit_threshold' => 10]);

    $user = User::factory()->create(['credits' => 10]);

    Livewire::actingAs($user)->test(\App\Livewire\Generator::class)
        ->set('topic', 'Drop below threshold')
        ->set('tone', 'promotional')->set('platforms', ['instagram'])->call('generate');

    expect($user->fresh()->low_credits_notified_at)->not->toBeNull();
    expect($user->fresh()->credits)->toBe(9);

    // Tops back up to exactly the threshold (>= threshold clears the flag) —
    // deliberately not topped up further, so the next generation drops it
    // back below the threshold and can re-fire the warning.
    $user->fresh()->increment('credits', 1);

    expect($user->fresh()->low_credits_notified_at)->toBeNull();

    Livewire::actingAs($user)->test(\App\Livewire\Generator::class)
        ->set('topic', 'Drop below threshold again')
        ->set('tone', 'promotional')->set('platforms', ['instagram'])->call('generate');

    expect($user->fresh()->unreadNotifications)->toHaveCount(2);
});

test('a team-context generation checks and warns on the team\'s credit balance, not the user\'s personal one', function () {
    config(['services.anthropic.fake' => true, 'postspark.low_credit_threshold' => 10]);

    $user = User::factory()->create(['credits' => 500, 'current_team_id' => null]);
    $team = Team::create(['name' => 'Rocket Squad', 'owner_id' => $user->id, 'credits' => 10]);
    $team->members()->attach($user->id, ['role' => 'owner']);
    $user->update(['current_team_id' => $team->id]);

    Livewire::actingAs($user->fresh())
        ->test(\App\Livewire\Generator::class)
        ->set('topic', 'Team context generation')
        ->set('tone', 'promotional')
        ->set('platforms', ['instagram'])
        ->call('generate');

    expect($team->fresh()->credits)->toBe(9);
    expect($user->fresh()->credits)->toBe(500); // personal balance untouched
    expect($team->fresh()->low_credits_notified_at)->not->toBeNull();
    expect($user->fresh()->unreadNotifications)->toHaveCount(1); // the acting user gets notified
});

// ===== Bell dropdown behavior =====

test('mark all as read clears every unread notification', function () {
    $user = User::factory()->create();
    $user->notify(new LowCreditsWarning(5));
    $user->notify(new LowCreditsWarning(3));

    expect($user->fresh()->unreadNotifications)->toHaveCount(2);

    Livewire::actingAs($user)
        ->test('layout.topbar')
        ->call('markAllAsRead');

    expect($user->fresh()->unreadNotifications)->toHaveCount(0);
});

test('a user cannot mark another user\'s notification as read', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $owner->notify(new LowCreditsWarning(5));

    $notification = $owner->fresh()->notifications->first();

    Livewire::actingAs($intruder)
        ->test('layout.topbar')
        ->call('markAsRead', $notification->id);

    expect($owner->fresh()->unreadNotifications)->toHaveCount(1);
});

test('the bell shows no unread dot when there are no notifications', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('You', false)
        ->assertSee('all caught up', false)
        ->assertDontSee('absolute top-1.5 right-1.5 size-2 rounded-full bg-red-500', false);
});

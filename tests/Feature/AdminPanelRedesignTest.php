<?php

use App\Models\User;

test('the admin panel link only appears in the topbar dropdown for admins', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $regular = User::factory()->create(['is_admin' => false]);

    $this->actingAs($admin)->get(route('dashboard'))->assertSee('Admin Panel');
    $this->actingAs($regular)->get(route('dashboard'))->assertDontSee('Admin Panel');
});

test('being redirected away from admin flashes a status message that the dashboard layout renders', function () {
    $user = User::factory()->create(['is_admin' => false]);

    $this->actingAs($user)->get('/admin')
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('status', "You don't have access to the admin panel.");

    // Same session, next request — this is exactly how the redirect flash plays out for a real visitor.
    $this->actingAs($user)->get(route('dashboard'))
        ->assertSee("You don't have access to the admin panel.");
});

test('the admin dashboard renders with the unified light sidebar/topbar, not the old dark theme', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->get('/admin')
        ->assertOk()
        ->assertSee('Admin')
        ->assertSee('Back to App')
        ->assertDontSee('bg-slate-950', false);
});

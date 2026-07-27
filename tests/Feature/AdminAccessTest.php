<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('allows an admin user to load the admin dashboard and sub-pages', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)->get('/admin')->assertOk();
    $this->actingAs($admin)->get('/admin/users')->assertOk();
    $this->actingAs($admin)->get('/admin/templates')->assertOk();
    $this->actingAs($admin)->get('/admin/generations')->assertOk();
});

it('redirects a non-admin user away from any admin route with a clear message', function () {
    $user = User::factory()->create(['is_admin' => false]);

    foreach (['/admin', '/admin/users', '/admin/templates', '/admin/generations'] as $path) {
        $this->actingAs($user)->get($path)
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('status', "You don't have access to the admin panel.");
    }
});

it('redirects a guest to login for admin routes', function () {
    $this->get('/admin')->assertRedirect('/login');
});

it('prevents an admin from demoting themselves', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    \Livewire\Livewire::actingAs($admin)
        ->test(\App\Livewire\Admin\Users::class)
        ->call('toggleAdmin', $admin->id)
        ->assertSet('errorMessage', "You can't remove your own admin access.");

    expect($admin->fresh()->is_admin)->toBeTrue();
});

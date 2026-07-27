<?php

use App\Models\Template;
use App\Models\User;
use Database\Seeders\TemplateSeeder;
use Livewire\Livewire;

test('templates page renders system templates and empty my-templates state', function () {
    $this->seed(TemplateSeeder::class);
    $user = User::factory()->create(['credits' => 50]);

    $this->actingAs($user)
        ->get(route('templates'))
        ->assertOk()
        ->assertSee('Product Launch')
        ->assertSee('Weekly Tip')
        ->assertSee('You haven', false);
});

test('a user can create a custom template and it only shows for them', function () {
    $owner = User::factory()->create(['credits' => 50]);
    $other = User::factory()->create(['credits' => 50]);

    Livewire::actingAs($owner)
        ->test(\App\Livewire\Templates::class)
        ->call('openForm')
        ->set('name', 'My Flash Sale')
        ->set('description', 'A quick promo template')
        ->set('category', 'special_offer')
        ->set('prompt_starter', 'Flash sale on [product] for [duration]...')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSee('My Flash Sale');

    $template = Template::where('name', 'My Flash Sale')->first();
    expect($template)->not->toBeNull();
    expect($template->is_system)->toBeFalse();
    expect($template->user_id)->toBe($owner->id);

    // Owner sees it in "My Templates"
    $this->actingAs($owner)
        ->get(route('templates'))
        ->assertSee('My Flash Sale');

    // Another user must never see someone else's custom template
    $this->actingAs($other)
        ->get(route('templates'))
        ->assertDontSee('My Flash Sale');

    // And it must not leak into that other user's Generator quick-template picker
    Livewire::actingAs($other)
        ->test(\App\Livewire\Generator::class)
        ->assertDontSee('My Flash Sale');
});

test('using a template pre-fills the generator via the template query param', function () {
    $this->seed(TemplateSeeder::class);
    $user = User::factory()->create(['credits' => 50]);
    $template = Template::where('name', 'Weekly Tip')->firstOrFail();

    Livewire::withQueryParams(['template' => $template->id])
        ->actingAs($user)
        ->test(\App\Livewire\Generator::class)
        ->assertSet('topic', $template->prompt_starter)
        ->assertSet('tone', $template->suggested_tone)
        ->assertSet('selectedTemplateId', $template->id);
});

test('a user can only delete their own custom template', function () {
    $owner = User::factory()->create(['credits' => 50]);
    $other = User::factory()->create(['credits' => 50]);

    $template = Template::create([
        'name' => 'Owner Only Template',
        'category' => 'event',
        'prompt_starter' => 'Test prompt',
        'icon' => '📅',
        'is_system' => false,
        'user_id' => $owner->id,
    ]);

    Livewire::actingAs($other)
        ->test(\App\Livewire\Templates::class)
        ->call('delete', $template->id);

    expect(Template::find($template->id))->not->toBeNull();

    Livewire::actingAs($owner)
        ->test(\App\Livewire\Templates::class)
        ->call('delete', $template->id);

    expect(Template::find($template->id))->toBeNull();
});

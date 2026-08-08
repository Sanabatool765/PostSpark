<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

Route::get('dashboard', \App\Livewire\Dashboard::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

Route::get('generator', \App\Livewire\Generator::class)
    ->middleware(['auth'])
    ->name('generator');

Route::get('history', \App\Livewire\History::class)
    ->middleware(['auth'])
    ->name('history');

Route::get('buy-credits', \App\Livewire\BuyCredits::class)
    ->middleware(['auth'])
    ->name('buy-credits');

Route::get('saved', \App\Livewire\SavedPosts::class)
    ->middleware(['auth'])
    ->name('saved');

Route::get('templates', \App\Livewire\Templates::class)
    ->middleware(['auth'])
    ->name('templates');

Route::get('brand-voice', \App\Livewire\BrandVoices::class)
    ->middleware(['auth'])
    ->name('brand-voice');

Route::get('calendar', \App\Livewire\Calendar::class)
    ->middleware(['auth'])
    ->name('calendar');

Route::get('social-accounts', \App\Livewire\SocialAccounts::class)
    ->middleware(['auth'])
    ->name('social-accounts');

Route::prefix('social')->name('social.')->middleware(['auth'])->group(function () {
    Route::get('{platform}/redirect', [\App\Http\Controllers\SocialAccountController::class, 'redirect'])->name('redirect');
    Route::get('{platform}/callback', [\App\Http\Controllers\SocialAccountController::class, 'callback'])->name('callback');
});

Route::prefix('teams')->name('teams.')->middleware(['auth'])->group(function () {
    Route::get('/', \App\Livewire\Teams\Index::class)->name('index');
    Route::get('/{team}', \App\Livewire\Teams\Show::class)->name('show');
});

Route::post('stripe/webhook', [\App\Http\Controllers\StripeWebhookController::class, 'handle'])
    ->name('stripe.webhook');

Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', \App\Livewire\Admin\Dashboard::class)->name('dashboard');
    Route::get('/users', \App\Livewire\Admin\Users::class)->name('users');
    Route::get('/templates', \App\Livewire\Admin\Templates::class)->name('templates');
    Route::get('/generations', \App\Livewire\Admin\Generations::class)->name('generations');
});

require __DIR__.'/auth.php';
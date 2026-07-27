<?php

use Illuminate\Support\Facades\Auth;
use Livewire\Volt\Component;

new class extends Component
{
    public string $tokenName = '';
    public ?string $newPlainTextToken = null;

    public function createToken(): void
    {
        $validated = $this->validate([
            'tokenName' => ['required', 'string', 'max:255'],
        ]);

        $token = Auth::user()->createToken($validated['tokenName']);

        $this->newPlainTextToken = $token->plainTextToken;
        $this->reset('tokenName');
    }

    public function revokeToken(int $tokenId): void
    {
        Auth::user()->tokens()->where('id', $tokenId)->delete();

        if ($this->newPlainTextToken) {
            $this->newPlainTextToken = null;
        }
    }

    public function dismissNewToken(): void
    {
        $this->newPlainTextToken = null;
    }
}; ?>

<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            {{ __('API Tokens') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            {{ __('Generate a personal access token to use the PostSpark API from external apps or scripts.') }}
        </p>
    </header>

    @if ($newPlainTextToken)
        <div class="mt-4 p-4 bg-red-50 border border-red-200 rounded-lg" x-data="{ copied: false }">
            <p class="text-sm font-semibold text-red-800 mb-2">
                {{ __('Your new API token — copy it now, you won\'t be able to see it again.') }}
            </p>
            <div class="flex items-center gap-2">
                <code class="flex-1 text-xs bg-white border border-red-200 rounded px-3 py-2 overflow-x-auto">{{ $newPlainTextToken }}</code>
                <button type="button"
                    x-on:click="navigator.clipboard.writeText(@js($newPlainTextToken)); copied = true; setTimeout(() => copied = false, 2000)"
                    class="text-xs px-3 py-2 border border-red-300 rounded-lg hover:bg-red-100 whitespace-nowrap">
                    <span x-show="!copied">📋 Copy</span>
                    <span x-show="copied" class="text-green-600">✓ Copied!</span>
                </button>
                <button type="button" wire:click="dismissNewToken" class="text-xs px-3 py-2 border rounded-md hover:bg-gray-50">
                    {{ __('Done') }}
                </button>
            </div>
        </div>
    @endif

    <form wire:submit="createToken" class="mt-6 flex items-end gap-4">
        <div class="flex-1">
            <x-input-label for="token_name" :value="__('Token Name')" />
            <x-text-input wire:model="tokenName" id="token_name" name="tokenName" type="text" class="mt-1 block w-full" placeholder="e.g. Zapier integration" />
            <x-input-error :messages="$errors->get('tokenName')" class="mt-2" />
        </div>

        <x-primary-button>{{ __('Generate API Token') }}</x-primary-button>
    </form>

    <div class="mt-8">
        <h3 class="text-sm font-medium text-gray-900 mb-3">{{ __('Existing Tokens') }}</h3>

        @if (Auth::user()->tokens->isEmpty())
            <p class="text-sm text-gray-500">{{ __('No API tokens yet.') }}</p>
        @else
            <div class="border rounded-md divide-y">
                @foreach (Auth::user()->tokens as $token)
                    <div class="flex items-center justify-between px-4 py-3" wire:key="token-{{ $token->id }}">
                        <div>
                            <p class="text-sm font-medium text-gray-800">{{ $token->name }}</p>
                            <p class="text-xs text-gray-400 mt-0.5">
                                {{ __('Created') }} {{ $token->created_at->diffForHumans() }}
                                @if ($token->last_used_at)
                                    · {{ __('Last used') }} {{ $token->last_used_at->diffForHumans() }}
                                @else
                                    · {{ __('Never used') }}
                                @endif
                            </p>
                        </div>
                        <button type="button" wire:click="revokeToken({{ $token->id }})"
                            wire:confirm="Revoke '{{ $token->name }}'? Apps using this token will stop working immediately."
                            class="text-xs px-3 py-1.5 border border-red-200 text-red-600 rounded-md hover:bg-red-50">
                            {{ __('Revoke') }}
                        </button>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>

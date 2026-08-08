@props(['variationId', 'postText', 'hashtags', 'accounts', 'images' => []])

<div
    x-data="{
        images: @js($images),
        selectedImageId: {{ !empty($images) ? end($images)['id'] : 'null' }},
        generating: false,
        generateError: '',
        outOfCredits: false,

        publishing: false,
        // Multi-select, not single - publishing to Facebook *and* Instagram
        // (or any combination of connected accounts) in one action means the
        // picker has to allow more than one at a time.
        selectedAccounts: @js($accounts->count() === 1 ? [(string) $accounts->first()->id] : []),
        publishResults: [],

        selectedImage() {
            return this.images.find(img => img.id === this.selectedImageId) || null;
        },

        selectImage(id) {
            this.selectedImageId = (this.selectedImageId === id) ? null : id;
        },

        toggleAccount(id) {
            id = String(id);
            this.selectedAccounts = this.selectedAccounts.includes(id)
                ? this.selectedAccounts.filter(a => a !== id)
                : [...this.selectedAccounts, id];
        },

        async generateImage() {
            this.generating = true;
            this.generateError = '';
            this.outOfCredits = false;

            try {
                const response = await fetch('/api/variations/{{ $variationId }}/generate-image', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    },
                });

                const data = await response.json();

                if (! response.ok) {
                    if (response.status === 402) {
                        this.outOfCredits = true;
                    } else {
                        this.generateError = data.message || 'Something went wrong.';
                    }
                    return;
                }

                this.images.push({ id: data.id, url: data.image_url });
                this.selectedImageId = data.id;
            } catch (e) {
                this.generateError = 'Network error. Please try again.';
            } finally {
                this.generating = false;
            }
        },

        async deleteImage(id) {
            try {
                await fetch(`/api/generated-images/${id}`, {
                    method: 'DELETE',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    },
                });
            } finally {
                this.images = this.images.filter(img => img.id !== id);
                if (this.selectedImageId === id) {
                    this.selectedImageId = this.images.length ? this.images[this.images.length - 1].id : null;
                }
            }
        },

        async publishToOne(accountId) {
            const response = await fetch('/api/variations/{{ $variationId }}/publish', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                },
                body: JSON.stringify({
                    social_account_id: accountId,
                    generated_image_id: this.selectedImageId,
                    caption: @js($postText),
                    hashtags: @js($hashtags),
                }),
            });

            const data = await response.json();

            return { ok: response.ok, data };
        },

        // Fires one publish request per selected account (Facebook + Instagram
        // both checked = two requests) rather than reshaping the publish
        // endpoint itself, which stays one-account-per-call and already tested.
        async publish() {
            if (! this.selectedAccounts.length) return;

            this.publishing = true;
            this.publishResults = [];

            const accountNames = @js($accounts->mapWithKeys(fn ($a) => [(string) $a->id => "{$a->account_name} (" . ucfirst($a->platform) . ')'])->all());

            const outcomes = await Promise.all(this.selectedAccounts.map(async (accountId) => {
                try {
                    const { ok, data } = await this.publishToOne(accountId);
                    return {
                        accountName: accountNames[accountId] || accountId,
                        success: ok,
                        message: ok ? null : (data.message || 'Something went wrong.'),
                        url: ok ? data.external_post_url : null,
                    };
                } catch (e) {
                    return { accountName: accountNames[accountId] || accountId, success: false, message: 'Network error.', url: null };
                }
            }));

            this.publishResults = outcomes;
            this.publishing = false;
        },
    }"
    class="mt-3 pt-3 border-t border-gray-100 space-y-3"
>
    {{-- Image gallery --}}
    <div>
        <template x-if="images.length">
            <div class="flex gap-2 flex-wrap mb-2">
                <template x-for="img in images" :key="img.id">
                    <div class="relative">
                        <img :src="img.url" x-on:click="selectImage(img.id)"
                            :class="selectedImageId === img.id ? 'ring-2 ring-red-600' : 'ring-1 ring-gray-200 opacity-70 hover:opacity-100'"
                            class="w-16 h-16 object-cover rounded-lg cursor-pointer transition">
                        <button type="button" x-on:click="deleteImage(img.id)"
                            class="absolute -top-1.5 -right-1.5 w-4 h-4 flex items-center justify-center rounded-full bg-white border border-gray-200 text-gray-400 hover:text-red-600 text-xs leading-none">
                            &times;
                        </button>
                    </div>
                </template>
            </div>
        </template>

        <template x-if="selectedImage()">
            <div class="mb-2">
                <img :src="selectedImage().url" class="w-full max-w-xs rounded-lg" alt="Selected image">
                <p class="text-xs text-gray-400 mt-1">Selected — this image will be attached when you publish.</p>
            </div>
        </template>

        <template x-if="images.length && !selectedImage()">
            <p class="text-xs text-gray-400 mb-2">No image selected — will publish as text-only.</p>
        </template>

        <div class="flex items-center gap-2 flex-wrap">
            <button x-on:click="generateImage()" type="button" :disabled="generating"
                class="text-sm px-4 py-1 border border-gray-200 rounded-lg hover:bg-gray-50 disabled:opacity-50">
                <span x-show="!generating" x-text="images.length ? '🔄 Generate another image' : '🖼️ Generate Image'"></span>
                <span x-show="generating">Generating…</span>
            </button>
        </div>

        <div x-show="outOfCredits" x-cloak class="p-2 bg-red-50 border border-red-200 rounded-lg mt-2">
            <p class="text-red-600 text-xs">
                ⚡ Not enough credits.
                <a href="{{ route('buy-credits') }}" class="underline font-semibold" wire:navigate>Buy Credits →</a>
            </p>
        </div>

        <p x-show="generateError" x-cloak x-text="generateError" class="text-xs text-red-600 mt-1"></p>
    </div>

    {{-- Publish --}}
    <div class="pt-2 border-t border-gray-50">
        @if ($accounts->isEmpty())
            <a href="{{ route('social-accounts') }}" wire:navigate class="text-xs text-gray-400 underline">
                Connect an account to publish
            </a>
        @else
            <div class="flex flex-col gap-1.5 mb-2">
                @foreach ($accounts as $account)
                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <input type="checkbox" value="{{ $account->id }}"
                            x-on:change="toggleAccount('{{ $account->id }}')"
                            :checked="selectedAccounts.includes('{{ $account->id }}')"
                            class="rounded border-gray-300 text-red-600 focus:ring-red-500">
                        {{ $account->account_name }} ({{ ucfirst($account->platform) }})
                    </label>
                @endforeach
            </div>

            <button x-on:click="publish()" type="button" :disabled="publishing || !selectedAccounts.length"
                class="text-sm px-4 py-1 border border-gray-200 rounded-lg hover:bg-gray-50 disabled:opacity-50">
                <span x-show="!publishing">📤 Publish<template x-if="selectedAccounts.length > 1"><span> to <span x-text="selectedAccounts.length"></span> accounts</span></template></span>
                <span x-show="publishing">Publishing…</span>
            </button>

            <template x-for="result in publishResults" :key="result.accountName">
                <p class="text-xs mt-1" :class="result.success ? 'text-green-600' : 'text-red-600'">
                    <span x-text="result.accountName"></span>:
                    <template x-if="result.success">
                        <span>✓ Published<template x-if="result.url"> — <a :href="result.url" target="_blank" class="underline">view post</a></template></span>
                    </template>
                    <template x-if="!result.success">
                        <span x-text="result.message"></span>
                    </template>
                </p>
            </template>
        @endif
    </div>
</div>

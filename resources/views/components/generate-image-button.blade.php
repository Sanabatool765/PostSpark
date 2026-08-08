@props(['variationId'])

<div x-data="{
        generating: false,
        imageUrl: null,
        imageId: null,
        errorMessage: '',
        outOfCredits: false,

        async generateImage() {
            this.generating = true;
            this.errorMessage = '';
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
                        this.errorMessage = data.message || 'Something went wrong.';
                    }
                    return;
                }

                this.imageUrl = data.image_url;
                this.imageId = data.id;
            } catch (e) {
                this.errorMessage = 'Network error. Please try again.';
            } finally {
                this.generating = false;
            }
        },

        async deleteImage() {
            if (! this.imageId) return;

            try {
                await fetch(`/api/generated-images/${this.imageId}`, {
                    method: 'DELETE',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    },
                });
            } finally {
                this.imageUrl = null;
                this.imageId = null;
            }
        },
    }"
    class="mt-3 pt-3 border-t border-gray-100"
>
    <div x-show="!imageUrl && !generating">
        <button x-on:click="generateImage()" type="button"
            class="text-sm px-4 py-1 border border-gray-200 rounded-lg hover:bg-gray-50">
            🖼️ Generate Image
        </button>
    </div>

    <div x-show="generating" x-cloak class="flex items-center gap-2 text-sm text-gray-500 py-2">
        <svg class="animate-spin h-4 w-4 text-red-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
        </svg>
        Generating image…
    </div>

    <div x-show="imageUrl && !generating" x-cloak>
        <img :src="imageUrl" class="w-full max-w-xs rounded-lg mb-2" alt="Generated image">
        <div class="flex gap-2 flex-wrap">
            <button x-on:click="generateImage()" type="button"
                class="text-sm px-4 py-1 border border-gray-200 rounded-lg hover:bg-gray-50">
                🔄 Regenerate
            </button>
            <a :href="imageUrl" download
                class="text-sm px-4 py-1 border border-gray-200 rounded-lg hover:bg-gray-50">
                ⬇️ Download
            </a>
            <button x-on:click="deleteImage()" type="button"
                class="text-sm px-4 py-1 border border-gray-200 rounded-lg hover:bg-gray-50 text-red-600">
                🗑️ Delete
            </button>
        </div>
    </div>

    <div x-show="outOfCredits" x-cloak class="p-2 bg-red-50 border border-red-200 rounded-lg mt-2">
        <p class="text-red-600 text-xs">
            ⚡ Not enough credits.
            <a href="{{ route('buy-credits') }}" class="underline font-semibold" wire:navigate>Buy Credits →</a>
        </p>
    </div>

    <p x-show="errorMessage" x-cloak x-text="errorMessage" class="text-xs text-red-600 mt-1"></p>
</div>

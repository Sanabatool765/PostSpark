@php $creditPool = auth()->user()->creditPool(); @endphp

<div x-data="{
        prompt: '',
        negativePrompt: '',
        generating: false,
        imageUrl: null,
        errorMessage: '',
        outOfCredits: false,
        copied: false,
        async generate() {
            this.generating = true;
            this.errorMessage = '';
            this.outOfCredits = false;
            this.imageUrl = null;

            try {
                const response = await fetch('/api/generate-image', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    },
                    body: JSON.stringify({ prompt: this.prompt, negative_prompt: this.negativePrompt }),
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

                // Re-renders the component: pulls the new row into recentImages
                // and re-evaluates the $creditPool badge above with the new balance.
                $wire.$refresh();
            } catch (e) {
                this.errorMessage = 'Network error. Please try again.';
            } finally {
                this.generating = false;
            }
        },
    }"
>
    <div class="mb-4">
        <span class="inline-flex items-center gap-1 text-sm font-semibold px-3 py-1.5 rounded-full {{ $creditPool->credits > 3 ? 'bg-pink-50 text-red-600' : 'bg-red-50 text-red-600' }}">
            ⚡ {{ $creditPool->credits }} Credits Remaining
            @if ($creditPool instanceof \App\Models\Team)
                · {{ $creditPool->name }}
            @else
                · Personal
            @endif
        </span>
    </div>

    <form @submit.prevent="generate()" class="space-y-4">
        <div>
            <label class="block text-sm font-medium text-gray-700">Prompt</label>
            <textarea x-model="prompt" rows="3" required minlength="3" maxlength="1000"
                class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm"
                placeholder="A watercolor fox sitting in an autumn forest, soft light"></textarea>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Negative prompt (optional)</label>
            <input x-model="negativePrompt" type="text" maxlength="1000"
                class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm"
                placeholder="blurry, low quality, watermark">
        </div>

        <button type="submit" :disabled="generating || prompt.length < 3"
            class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-white disabled:opacity-50">
            <span x-show="!generating">Generate Image</span>
            <span x-show="generating">Generating…</span>
        </button>

        <div x-show="outOfCredits" class="p-3 bg-red-50 border border-red-200 rounded-lg">
            <p class="text-red-600 text-sm">
                ⚡ You don't have enough credits for this.
                <a href="{{ route('buy-credits') }}" class="underline font-semibold" wire:navigate>Buy Credits →</a>
            </p>
        </div>

        <p x-show="errorMessage" x-text="errorMessage" class="text-sm text-red-600"></p>
    </form>

    <div x-show="imageUrl" class="mt-6 rounded-xl border border-gray-100 p-4">
        <img :src="imageUrl" class="max-w-full rounded-lg" alt="Generated image">

        <div class="mt-3 flex gap-2">
            <button type="button"
                x-on:click="navigator.clipboard.writeText(imageUrl); copied = true; setTimeout(() => copied = false, 2000)"
                class="text-sm rounded-lg border px-3 py-1.5">
                <span x-show="!copied">Copy URL</span>
                <span x-show="copied">Copied!</span>
            </button>

            <a :href="imageUrl" download class="text-sm rounded-lg border px-3 py-1.5">Download</a>
        </div>
    </div>

    <div class="mt-10 grid grid-cols-4 gap-3">
        @foreach ($this->recentImages as $img)
            <img src="{{ $img->image_url }}" class="rounded-lg" alt="{{ $img->prompt }}">
        @endforeach
    </div>
</div>

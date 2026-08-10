@props(['availableVariations' => []])

<div class="bg-white rounded-2xl shadow-sm p-6 sm:p-8"
    x-data="{
        mode: 'prompt', // 'prompt' | 'caption'
        prompt: '',
        selectedCaptionId: '',

        images: [],
        selectedImageId: null,

        generating: false,
        generateError: '',
        outOfCredits: false,

        attachTargetId: '',
        attaching: false,
        attachError: '',
        attachSuccess: '',

        captionLabel(id) {
            const found = @js($availableVariations).find(v => String(v.id) === String(id));
            return found ? found.label : '';
        },

        selectedImage() {
            return this.images.find(img => img.id === this.selectedImageId) || null;
        },

        selectImage(id) {
            this.selectedImageId = id;
        },

        resetGenerateFeedback() {
            this.generateError = '';
            this.outOfCredits = false;
            this.attachSuccess = '';
            this.attachError = '';
        },

        async runGenerate(url, body) {
            this.generating = true;
            this.resetGenerateFeedback();

            try {
                const response = await fetch(url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    },
                    body: body ? JSON.stringify(body) : undefined,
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

                this.images.push({
                    id: data.id,
                    url: data.image_url,
                    prompt: data.prompt || null,
                    provider: data.provider || null,
                });
                this.selectedImageId = data.id;
            } catch (e) {
                this.generateError = 'Network error. Please try again.';
            } finally {
                this.generating = false;
            }
        },

        generateFromPrompt() {
            if (this.prompt.trim().length < 3) return;
            this.runGenerate('/api/images/generate', { prompt: this.prompt });
        },

        generateFromCaption() {
            if (! this.selectedCaptionId) return;
            this.runGenerate(`/api/variations/${this.selectedCaptionId}/generate-image`, null);
        },

        generateAgain() {
            const img = this.selectedImage();
            if (img && img.prompt) {
                this.runGenerate('/api/images/generate', { prompt: img.prompt });
            } else if (this.mode === 'caption' && this.selectedCaptionId) {
                this.generateFromCaption();
            } else if (this.prompt.trim().length >= 3) {
                this.generateFromPrompt();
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

        async useForPost() {
            if (! this.selectedImageId || ! this.attachTargetId) return;

            this.attaching = true;
            this.attachError = '';
            this.attachSuccess = '';

            try {
                const response = await fetch(`/api/generated-images/${this.selectedImageId}/attach`, {
                    method: 'PATCH',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    },
                    body: JSON.stringify({ variation_id: this.attachTargetId }),
                });

                const data = await response.json();

                if (! response.ok) {
                    this.attachError = data.message || 'Could not attach this image.';
                    return;
                }

                this.attachSuccess = `Attached to '${this.captionLabel(this.attachTargetId)}' — publish it from that caption's card below.`;
                // The target caption's own post-actions gallery is server-seeded
                // from its generatedImages() relationship - refresh so it picks
                // up the image we just attached, instead of duplicating that
                // gallery/publish UI here.
                $wire.$refresh();
            } catch (e) {
                this.attachError = 'Network error. Please try again.';
            } finally {
                this.attaching = false;
            }
        },
    }"
>
    <div class="flex items-start gap-2 mb-6">
        <span class="text-2xl leading-none">🖼️</span>
        <div>
            <h2 class="text-lg font-bold text-gray-900">AI Image Generator</h2>
            <p class="text-sm text-gray-500 mt-0.5">Generate a standalone image from a prompt — no caption required.</p>
        </div>
    </div>

    {{-- Mode tabs --}}
    <div class="inline-flex items-center gap-1 p-1 rounded-lg bg-gray-100 mb-4">
        <button type="button" x-on:click="mode = 'prompt'"
            class="px-4 py-1.5 rounded-md text-sm font-semibold transition"
            :class="mode === 'prompt' ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-500 hover:text-gray-700'">
            Describe an Image
        </button>
        <button type="button" x-on:click="mode = 'caption'"
            class="px-4 py-1.5 rounded-md text-sm font-semibold transition"
            :class="mode === 'caption' ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-500 hover:text-gray-700'">
            From a Caption
        </button>
    </div>

    {{-- Direct prompt mode --}}
    <div x-show="mode === 'prompt'">
        <label class="block text-sm font-semibold text-gray-800 mb-1">Describe the image you want</label>
        <div class="relative mb-1">
            <textarea x-model="prompt" rows="3" maxlength="1000"
                class="w-full rounded-lg border-gray-200 shadow-sm text-sm focus:border-red-500 focus:ring-red-500 pb-6"
                placeholder="e.g. Luxury premium white fleece bathrobe in a modern elegant bathroom, warm lighting, realistic product photography"></textarea>
            <span class="absolute bottom-2 right-3 text-xs text-gray-400" x-text="prompt.length + '/1000'"></span>
        </div>

        <button type="button" x-on:click="generateFromPrompt()" :disabled="generating || prompt.trim().length < 3"
            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-gradient-to-r from-red-600 to-pink-600 text-white font-semibold shadow-sm shadow-red-600/20 hover:from-red-700 hover:to-pink-700 disabled:opacity-50 transition mt-2">
            <span x-show="!generating">✨ Generate AI Image</span>
            <span x-show="generating" class="inline-flex items-center gap-2">
                <svg class="animate-spin size-4" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
                Generating…
            </span>
        </button>
    </div>

    {{-- Generate from caption mode --}}
    <div x-show="mode === 'caption'">
        @if (empty($availableVariations))
            <p class="text-sm text-gray-400">No captions on this page yet — generate a post above first, or switch to "Describe an Image".</p>
        @else
            <label class="block text-sm font-semibold text-gray-800 mb-1">Choose a caption to base the image on</label>
            <select x-model="selectedCaptionId" class="w-full rounded-lg border-gray-200 shadow-sm text-sm focus:border-red-500 focus:ring-red-500 mb-3">
                <option value="">Select a caption…</option>
                @foreach ($availableVariations as $v)
                    <option value="{{ $v['id'] }}">{{ $v['label'] }}</option>
                @endforeach
            </select>

            <button type="button" x-on:click="generateFromCaption()" :disabled="generating || !selectedCaptionId"
                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-gradient-to-r from-red-600 to-pink-600 text-white font-semibold shadow-sm shadow-red-600/20 hover:from-red-700 hover:to-pink-700 disabled:opacity-50 transition">
                <span x-show="!generating">✨ Generate From Selected Caption</span>
                <span x-show="generating">Generating…</span>
            </button>
        @endif
    </div>

    <div x-show="outOfCredits" x-cloak class="p-3 bg-red-50 border border-red-200 rounded-lg mt-3">
        <p class="text-red-600 text-sm">
            ⚡ Not enough credits.
            <a href="{{ route('buy-credits') }}" class="underline font-semibold" wire:navigate>Buy Credits →</a>
        </p>
    </div>

    <p x-show="generateError" x-cloak x-text="generateError" class="text-sm text-red-600 mt-2"></p>

    {{-- Gallery --}}
    <template x-if="images.length">
        <div class="mt-6 pt-6 border-t border-gray-100">
            <h3 class="text-sm font-semibold text-gray-800 mb-3">Generated Images</h3>

            <div class="flex gap-2 flex-wrap mb-4">
                <template x-for="img in images" :key="img.id">
                    <div class="relative">
                        <img :src="img.url" x-on:click="selectImage(img.id)"
                            :class="selectedImageId === img.id ? 'ring-2 ring-red-600' : 'ring-1 ring-gray-200 opacity-70 hover:opacity-100'"
                            class="w-20 h-20 object-cover rounded-lg cursor-pointer transition">
                        <button type="button" x-on:click="deleteImage(img.id)"
                            class="absolute -top-1.5 -right-1.5 w-5 h-5 flex items-center justify-center rounded-full bg-white border border-gray-200 text-gray-400 hover:text-red-600 text-xs leading-none">
                            &times;
                        </button>
                    </div>
                </template>
            </div>

            {{-- Selected image preview --}}
            <template x-if="selectedImage()">
                <div class="rounded-xl border border-gray-100 p-4">
                    <img :src="selectedImage().url" class="w-full max-w-sm rounded-lg mb-3" alt="Selected generated image">

                    <p class="text-xs text-gray-500 mb-1">
                        <span class="font-semibold text-gray-700">Prompt used:</span>
                        <span x-text="selectedImage().prompt || '—'"></span>
                    </p>
                    <p class="text-xs text-gray-500 mb-3">
                        <span class="font-semibold text-gray-700">Provider:</span>
                        <span x-text="selectedImage().provider || '—'"></span>
                        · <span class="text-green-600">✓ Completed</span>
                    </p>

                    <div class="flex items-center gap-2 flex-wrap">
                        <button type="button" x-on:click="generateAgain()" :disabled="generating"
                            class="text-sm px-4 py-1.5 border border-gray-200 rounded-lg hover:bg-gray-50 disabled:opacity-50">
                            🔄 Generate Again
                        </button>
                        <a :href="selectedImage().url" download
                            class="text-sm px-4 py-1.5 border border-gray-200 rounded-lg hover:bg-gray-50">
                            ⬇️ Download
                        </a>
                        <button type="button" x-on:click="deleteImage(selectedImageId)"
                            class="text-sm px-4 py-1.5 border border-gray-200 rounded-lg hover:bg-gray-50 text-red-600">
                            🗑️ Delete
                        </button>
                    </div>

                    {{-- Use for Post --}}
                    <div class="mt-4 pt-4 border-t border-gray-50">
                        @if (empty($availableVariations))
                            <p class="text-xs text-gray-400">Generate a caption above to attach this image to a post.</p>
                        @else
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Use for Post — attach to caption</label>
                            <div class="flex items-center gap-2 flex-wrap">
                                <select x-model="attachTargetId" class="text-sm rounded-lg border-gray-200 shadow-sm py-1.5">
                                    <option value="">Select a caption…</option>
                                    @foreach ($availableVariations as $v)
                                        <option value="{{ $v['id'] }}">{{ $v['label'] }}</option>
                                    @endforeach
                                </select>
                                <button type="button" x-on:click="useForPost()" :disabled="attaching || !attachTargetId"
                                    class="text-sm px-4 py-1.5 border border-gray-200 rounded-lg hover:bg-gray-50 disabled:opacity-50">
                                    <span x-show="!attaching">📎 Use for Post</span>
                                    <span x-show="attaching">Attaching…</span>
                                </button>
                            </div>

                            <p x-show="attachSuccess" x-cloak x-text="attachSuccess" class="text-xs text-green-600 mt-2"></p>
                            <p x-show="attachError" x-cloak x-text="attachError" class="text-xs text-red-600 mt-2"></p>
                        @endif
                    </div>
                </div>
            </template>
        </div>
    </template>
</div>

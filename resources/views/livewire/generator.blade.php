<div>
    @php $creditPool = auth()->user()->creditPool(); @endphp

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
        {{-- ============ CENTER COLUMN ============ --}}
        <div class="xl:col-span-2 space-y-6">
            <div class="bg-white rounded-2xl shadow-sm p-6 sm:p-8">
                {{-- Header --}}
                <div class="flex flex-wrap items-start justify-between gap-3 mb-6">
                    <div class="flex items-start gap-2">
                        <span class="text-2xl leading-none">✨</span>
                        <div>
                            <h1 class="text-2xl font-bold text-gray-900">AI Social Media Post Generator</h1>
                            <p class="text-sm text-gray-500 mt-0.5">Create engaging posts in seconds with the power of AI.</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-3">
                        <span class="inline-flex items-center gap-1 text-sm font-semibold px-3 py-1.5 rounded-full {{ $creditPool->credits > 3 ? 'bg-pink-50 text-red-600' : 'bg-red-50 text-red-600' }}">
                            ⚡ {{ $creditPool->credits }} Credits Remaining
                            <span class="opacity-60 font-normal">
                                · {{ $creditPool instanceof \App\Models\Team ? $creditPool->name : 'Personal' }}
                            </span>
                        </span>
                        <a href="{{ route('buy-credits') }}" wire:navigate class="text-sm font-semibold text-red-600 hover:text-red-700">
                            Upgrade
                        </a>
                    </div>
                </div>

                {{-- Single / Bulk mode tabs --}}
                <div class="inline-flex items-center gap-1 p-1 rounded-lg bg-gray-100 mb-6">
                    <button type="button" wire:click="toggleBulkMode" @if (! $bulkMode) disabled @endif
                        class="px-4 py-1.5 rounded-md text-sm font-semibold transition {{ ! $bulkMode ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-500 hover:text-gray-700' }}">
                        Single Post
                    </button>
                    <button type="button" wire:click="toggleBulkMode" @if ($bulkMode) disabled @endif
                        class="px-4 py-1.5 rounded-md text-sm font-semibold transition {{ $bulkMode ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-500 hover:text-gray-700' }}">
                        ⚡ Bulk Generate
                    </button>
                </div>

                @if (! $bulkMode)
                    {{-- Templates --}}
                    <label class="block text-sm font-semibold text-gray-800 mb-2">Quick Templates</label>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 mb-6">
                        @foreach ($templates as $t)
                            <button type="button" wire:click="useTemplate({{ $t['id'] }})"
                                class="flex items-center gap-2 text-sm font-medium px-3 py-2.5 rounded-lg border transition {{ $selectedTemplateId === $t['id'] ? 'bg-gradient-to-r from-red-600 to-pink-600 text-white border-transparent shadow-sm' : 'bg-white border-gray-200 text-gray-700 hover:bg-gray-50' }}">
                                <span>{{ $t['icon'] }}</span>
                                <span class="truncate">{{ $t['name'] }}</span>
                            </button>
                        @endforeach
                    </div>

                    {{-- Topic --}}
                    <div class="flex items-center gap-1.5 mb-1">
                        <label class="block text-sm font-semibold text-gray-800">
                            Topic / Description {{ $image ? '(optional — image attached)' : '' }}
                        </label>
                        <svg class="size-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"
                             title="Describe what you're posting about, or attach an image below instead.">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
                        </svg>
                    </div>
                    <div class="relative mb-1" x-data="{ len: {{ strlen($topic) }} }">
                        <textarea wire:model="topic" x-on:input="len = $event.target.value.length" rows="3" maxlength="500"
                            class="w-full rounded-lg border-gray-200 shadow-sm text-sm focus:border-red-500 focus:ring-red-500 pb-6"
                            placeholder="e.g. Launching our new summer collection with 20% off"></textarea>
                        <span class="absolute bottom-2 right-3 text-xs text-gray-400" x-text="len + '/500'"></span>
                    </div>
                    @error('topic') <p class="text-red-500 text-sm mb-2">{{ $message }}</p> @enderror

                    {{-- Image upload --}}
                    <label class="block text-sm font-semibold text-gray-800 mb-1 mt-5">Or upload an image to caption (optional)</label>

                    @if ($image)
                        <div class="flex items-start gap-3 mb-1 rounded-lg border border-gray-200 p-3">
                            @if ($image->isPreviewable())
                                <img src="{{ $image->temporaryUrl() }}" alt="Upload preview" class="w-20 h-20 object-cover rounded-lg border border-gray-200">
                            @else
                                <div class="w-20 h-20 flex items-center justify-center rounded-lg border border-gray-200 bg-gray-50 text-gray-400 text-xs text-center px-1">
                                    Preview unavailable
                                </div>
                            @endif
                            <div class="flex-1">
                                <p class="text-xs text-gray-500 mb-2">{{ $image->getClientOriginalName() }}</p>
                                <button type="button" wire:click="removeImage" class="inline-flex items-center gap-1 text-xs px-3 py-1 border border-gray-200 rounded-lg hover:bg-gray-50">
                                    <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                    Remove image
                                </button>
                            </div>
                        </div>
                    @else
                        <div class="relative rounded-xl border-2 border-dashed border-red-200 bg-red-50/30 hover:bg-red-50/60 transition px-6 py-10 text-center">
                            <input type="file" wire:model="image" accept=".jpg,.jpeg,.png,.webp"
                                class="absolute inset-0 z-10 w-full h-full opacity-0 cursor-pointer">
                            <div class="flex flex-col items-center gap-2 pointer-events-none">
                                <svg class="size-8 text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 16.5V9.75m0 0l-3.75 3.75M12 9.75l3.75 3.75M3 15a4.5 4.5 0 004.5 4.5H18a4.5 4.5 0 001.5-8.742A4.5 4.5 0 0013.5 6a4.5 4.5 0 00-8.5 1.5A4.5 4.5 0 003 15z" />
                                </svg>
                                <p class="text-sm text-gray-600">
                                    Drag &amp; drop your image here or <span class="text-red-600 font-semibold">Browse Files</span>
                                </p>
                            </div>
                        </div>
                        <p class="text-xs text-gray-400 mt-1">JPG, PNG or WEBP, up to 5MB.</p>
                    @endif

                    <div wire:loading wire:target="image" class="text-xs text-red-500 mt-1">Uploading image...</div>
                    @error('image') <p class="text-red-500 text-sm mb-2">{{ $message }}</p> @enderror

                    {{-- Keywords + Link --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-5">
                        <div>
                            <label class="block text-sm font-semibold text-gray-800 mb-1">Key points / keywords (optional)</label>
                            <input type="text" wire:model="keywords"
                                class="w-full rounded-lg border-gray-200 shadow-sm text-sm focus:border-red-500 focus:ring-red-500"
                                placeholder="e.g. eco-friendly, limited stock, free shipping">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-800 mb-1">Link or product to feature (optional)</label>
                            <input type="text" wire:model="link"
                                class="w-full rounded-lg border-gray-200 shadow-sm text-sm focus:border-red-500 focus:ring-red-500"
                                placeholder="e.g. yourstore.com/summer or Summer Tote Bag">
                        </div>
                    </div>
                @else
                    {{-- Bulk topics --}}
                    <div class="flex items-center gap-1.5 mb-1">
                        <label class="block text-sm font-semibold text-gray-800">Topics ({{ count($bulkTopics) }}/{{ \App\Livewire\Generator::BULK_MAX_TOPICS }})</label>
                        <svg class="size-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"
                             title="Each row generates its own post using the shared Tone and Platforms below.">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
                        </svg>
                    </div>

                    <div class="space-y-2 mb-2">
                        @foreach ($bulkTopics as $i => $bt)
                            <div class="flex items-start gap-2" wire:key="bulk-topic-{{ $i }}">
                                <span class="flex-shrink-0 size-8 flex items-center justify-center rounded-lg bg-gray-50 text-xs font-semibold text-gray-400 mt-0.5">{{ $i + 1 }}</span>
                                <textarea wire:model="bulkTopics.{{ $i }}" rows="1" maxlength="500"
                                    class="w-full rounded-lg border-gray-200 shadow-sm text-sm focus:border-red-500 focus:ring-red-500"
                                    placeholder="e.g. Launching our new summer collection with 20% off"></textarea>
                                <button type="button" wire:click="removeBulkTopic({{ $i }})"
                                    @if (count($bulkTopics) <= 1) disabled @endif
                                    class="flex-shrink-0 size-8 flex items-center justify-center rounded-lg border border-gray-200 text-gray-400 hover:bg-gray-50 hover:text-red-500 disabled:opacity-40 disabled:hover:text-gray-400 mt-0.5">
                                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>
                        @endforeach
                    </div>

                    <button type="button" wire:click="addBulkTopic"
                        @if (count($bulkTopics) >= \App\Livewire\Generator::BULK_MAX_TOPICS) disabled @endif
                        class="inline-flex items-center gap-1.5 text-sm font-semibold text-red-600 hover:text-red-700 disabled:opacity-40 disabled:hover:text-red-600 mt-1 mb-1">
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        Add Another Topic
                    </button>
                @endif

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                    {{-- Tone --}}
                    <div>
                        <label class="block text-sm font-semibold text-gray-800 mb-1">Tone</label>
                        <div class="relative">
                            <svg class="absolute left-3 top-1/2 -translate-y-1/2 size-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.34 15.84c-.688-.06-1.386-.09-2.09-.09H7.5a4.5 4.5 0 110-9h.75c.704 0 1.402-.03 2.09-.09m0 9.18c2.32.024 4.597.24 6.816.627 1.336.232 2.284 1.398 2.284 2.75v.108c0 .285.34.472.586.28a10.503 10.503 0 003.71-6.63c.023-.157-.111-.286-.27-.286H16.5m-6.16 5.34a37.196 37.196 0 010-9.18" />
                            </svg>
                            <select wire:model="tone" class="w-full rounded-lg border-gray-200 shadow-sm text-sm pl-9 focus:border-red-500 focus:ring-red-500">
                                @foreach ($tones as $t)
                                    <option value="{{ $t }}">{{ ucfirst($t) }}</option>
                                @endforeach
                            </select>
                        </div>

                        @if ($this->activeBrandVoice)
                            <p class="text-xs text-gray-500 mt-1.5">
                                <span class="inline-flex items-center gap-1 text-red-600 font-medium">
                                    <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 01.865-.501 48.172 48.172 0 003.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z" />
                                    </svg>
                                    Brand Voice: {{ $this->activeBrandVoice->name }} is active
                                </span>
                                <a href="{{ route('brand-voice') }}" wire:navigate class="underline hover:text-gray-700">Manage</a>
                            </p>
                        @endif
                    </div>

                    {{-- Platforms (multi-select) --}}
                    <div>
                        <label class="block text-sm font-semibold text-gray-800 mb-1">Platforms</label>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($platformOptions as $p)
                                <button type="button" wire:click="togglePlatform('{{ $p }}')"
                                    class="inline-flex items-center gap-1.5 text-sm font-medium px-3 py-1.5 rounded-lg border transition {{ in_array($p, $platforms) ? 'bg-gradient-to-r from-red-600 to-pink-600 text-white border-transparent shadow-sm' : 'bg-white border-gray-200 text-gray-700 hover:bg-gray-50' }}">
                                    <x-platform-icon :platform="$p" class="size-4" />
                                    {{ ucfirst($p) }}
                                </button>
                            @endforeach
                        </div>
                        @error('platforms') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                @if (! $bulkMode)
                    <div class="flex items-center gap-4 mt-6">
                        <button wire:click="generate" wire:loading.attr="disabled" wire:target="generate"
                            @if ($processingState === 'processing') disabled @endif
                            class="flex-1 inline-flex items-center justify-center gap-2 px-6 py-3 rounded-lg bg-gradient-to-r from-red-600 to-pink-600 text-white font-semibold shadow-sm shadow-red-600/20 hover:from-red-700 hover:to-pink-700 disabled:opacity-50 transition">
                            <span wire:loading.remove wire:target="generate" class="inline-flex items-center gap-2">
                                ✨ {{ $processingState === 'processing' ? 'Generating...' : 'Generate Post' }}
                                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.25 8.25L21 12m0 0l-3.75 3.75M21 12H3" />
                                </svg>
                            </span>
                            <span wire:loading wire:target="generate">Starting...</span>
                        </button>

                        <span class="text-sm text-red-500 font-medium whitespace-nowrap">
                            This will cost {{ count($platforms) }} credit{{ count($platforms) === 1 ? '' : 's' }}
                        </span>
                    </div>

                    @if ($errorMessage === 'no_credits')
                        <div class="mt-4 p-3 bg-red-50 border border-red-200 rounded-lg">
                            <p class="text-red-600 text-sm">
                                ⚡ You need {{ count($platforms) }} credit{{ count($platforms) === 1 ? '' : 's' }} for {{ count($platforms) }} platform{{ count($platforms) === 1 ? '' : 's' }}, but you don't have enough.
                                <a href="{{ route('buy-credits') }}" class="underline font-semibold" wire:navigate>Buy Credits →</a>
                            </p>
                        </div>
                    @elseif ($errorMessage)
                        <p class="text-red-500 mt-4 text-sm">{{ $errorMessage }}</p>
                    @endif
                @else
                    <div class="flex items-center gap-4 mt-6"
                        x-data="{
                            async runBulk() {
                                await $wire.startBulkGenerate();
                                while ($wire.bulkProcessingState === 'processing') {
                                    await $wire.processBulkTopic();
                                }
                            }
                        }">
                        <button type="button" @click="runBulk()"
                            wire:loading.attr="disabled" wire:target="startBulkGenerate,processBulkTopic"
                            @if ($bulkProcessingState === 'processing') disabled @endif
                            class="flex-1 inline-flex items-center justify-center gap-2 px-6 py-3 rounded-lg bg-gradient-to-r from-red-600 to-pink-600 text-white font-semibold shadow-sm shadow-red-600/20 hover:from-red-700 hover:to-pink-700 disabled:opacity-50 transition">
                            ✨ {{ $bulkProcessingState === 'processing' ? 'Generating batch...' : 'Generate Batch' }}
                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.25 8.25L21 12m0 0l-3.75 3.75M21 12H3" />
                            </svg>
                        </button>

                        <span class="text-sm text-red-500 font-medium whitespace-nowrap">
                            This will cost {{ $this->bulkCreditEstimate }} credit{{ $this->bulkCreditEstimate === 1 ? '' : 's' }} for {{ count($bulkTopics) }} post{{ count($bulkTopics) === 1 ? '' : 's' }}
                        </span>
                    </div>

                    @if ($errorMessage)
                        <p class="text-red-500 mt-4 text-sm">{{ $errorMessage }}</p>
                    @endif
                @endif
            </div>

            <x-ai-image-generator :available-variations="$this->availableVariations" />

            {{-- Poll for batch completion while jobs run in the background --}}
            @if (! $bulkMode && $processingState === 'processing')
                <div wire:poll.1500ms="checkBatchStatus"></div>

                <div class="bg-white rounded-2xl shadow-sm p-6 flex items-center gap-3">
                    <svg class="animate-spin size-5 text-red-600" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <p class="text-sm text-gray-600">Generating your posts for {{ implode(', ', array_map('ucfirst', $platforms)) }}... this usually takes a few seconds.</p>
                </div>
            @endif

            {{-- Bulk batch progress + results --}}
            @if ($bulkMode && $bulkProcessingState !== 'idle')
                <div class="bg-white rounded-2xl shadow-sm p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="font-semibold text-gray-800">Batch Progress</h3>
                        @if ($bulkProcessingState === 'done')
                            <span class="text-sm font-medium text-gray-600">
                                {{ $bulkSuccessCount }} of {{ count($bulkResults) }} generated successfully
                                @if ($bulkSkippedCount)
                                    · {{ $bulkSkippedCount }} skipped (insufficient credits)
                                @endif
                                @if ($bulkFailedCount)
                                    · {{ $bulkFailedCount }} failed
                                @endif
                            </span>
                        @endif
                    </div>

                    <div class="space-y-2">
                        @foreach ($bulkResults as $i => $row)
                            <div class="flex items-center gap-3 px-3 py-2 rounded-lg border border-gray-100" wire:key="bulk-progress-{{ $i }}">
                                <span class="flex-shrink-0">
                                    @if ($row['status'] === 'pending')
                                        <span class="block size-2.5 rounded-full bg-gray-300"></span>
                                    @elseif (in_array($row['status'], ['processing'], true))
                                        <svg class="animate-spin size-4 text-red-600" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                        </svg>
                                    @elseif ($row['status'] === 'completed')
                                        <svg class="size-4 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                        </svg>
                                    @elseif ($row['status'] === 'skipped')
                                        <svg class="size-4 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                                        </svg>
                                    @else
                                        <svg class="size-4 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    @endif
                                </span>
                                <span class="text-sm text-gray-700 truncate flex-1">{{ \Illuminate\Support\Str::limit($row['topic'], 60) }}</span>
                                <span class="text-xs font-medium whitespace-nowrap
                                    {{ match($row['status']) {
                                        'completed' => 'text-green-600',
                                        'failed' => 'text-red-500',
                                        'skipped' => 'text-amber-600',
                                        'processing' => 'text-red-500',
                                        default => 'text-gray-400',
                                    } }}">
                                    {{ ucfirst($row['status']) }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>

                @if ($bulkProcessingState === 'done')
                    <div class="space-y-6">
                        @foreach ($bulkResults as $ti => $row)
                            @continue ($row['status'] === 'skipped')
                            <div wire:key="bulk-result-{{ $ti }}">
                                <div class="flex items-center gap-2 mb-3">
                                    <span class="text-sm font-bold text-gray-800">{{ \Illuminate\Support\Str::limit($row['topic'], 70) }}</span>
                                    <span class="h-px flex-1 bg-gray-200"></span>
                                </div>

                                @if ($row['status'] === 'failed' && empty($row['platforms']))
                                    <div class="bg-white rounded-2xl shadow-sm p-5">
                                        <p class="text-red-500 text-sm">⚠️ {{ $row['error_message'] ?? 'Generation failed for this topic.' }}</p>
                                    </div>
                                @else
                                    <div class="space-y-4">
                                        @foreach ($row['platforms'] as $platform => $group)
                                            @if ($group['status'] === 'failed')
                                                <div class="bg-white rounded-2xl shadow-sm p-5 flex items-center gap-3">
                                                    <x-platform-icon :platform="$platform" class="size-4 text-gray-400" />
                                                    <p class="text-red-500 text-sm">⚠️ Generation failed for {{ ucfirst($platform) }}.</p>
                                                </div>
                                            @else
                                                @foreach ($group['variations'] as $vi => $v)
                                                    @php $bulkKey = $ti.'|'.$platform.'|'.$vi; @endphp
                                                    <div class="bg-white rounded-2xl shadow-sm p-5" x-data="{ copied: false }" wire:key="bulk-variation-{{ $ti }}-{{ $platform }}-{{ $vi }}">
                                                        <div class="flex justify-between items-center mb-2">
                                                            <span class="inline-flex items-center gap-1.5 text-sm font-semibold text-red-600">
                                                                <x-platform-icon :platform="$platform" class="size-4" />
                                                                {{ ucfirst($platform) }} · Variation {{ $vi + 1 }}
                                                            </span>
                                                            <span class="text-xs text-gray-400">{{ $v['character_count'] }} chars</span>
                                                        </div>

                                                        <p class="text-gray-800 whitespace-pre-line mb-2">{{ $v['post_text'] }}</p>
                                                        <p class="text-red-500 text-sm mb-3">{{ $v['hashtags'] }}</p>

                                                        <div class="flex gap-2 flex-wrap">
                                                            <button
                                                                x-on:click="navigator.clipboard.writeText(@js($v['post_text'] . "\n\n" . $v['hashtags'])); copied = true; setTimeout(() => copied = false, 2000)"
                                                                class="text-sm px-4 py-1 border border-gray-200 rounded-lg hover:bg-gray-50">
                                                                <span x-show="!copied">📋 Copy</span>
                                                                <span x-show="copied" class="text-green-600">✓ Copied!</span>
                                                            </button>

                                                            @if (in_array($bulkKey, $bulkSavedKeys))
                                                                <span class="text-sm px-4 py-1 text-green-600">❤️ Saved</span>
                                                            @else
                                                                <button wire:click="saveBulk({{ $ti }}, '{{ $platform }}', {{ $vi }})"
                                                                    class="text-sm px-4 py-1 border border-gray-200 rounded-lg hover:bg-gray-50">
                                                                    🤍 Save
                                                                </button>
                                                            @endif
                                                        </div>

                                                        <x-post-actions :variation-id="$v['id']" :post-text="$v['post_text']" :hashtags="$v['hashtags']" :accounts="$this->socialAccounts" :images="$v['images'] ?? []" />
                                                    </div>
                                                @endforeach
                                            @endif
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            @endif

            {{-- Results, grouped by platform --}}
            @if (! $bulkMode && count($results))
                <div class="flex justify-between items-center">
                    <h3 class="font-semibold text-gray-800">Results</h3>
                    <button wire:click="regenerate" wire:loading.attr="disabled" wire:target="regenerate"
                        class="inline-flex items-center gap-1.5 text-sm px-4 py-1.5 border border-red-200 text-red-600 rounded-lg hover:bg-red-50 disabled:opacity-50">
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                        </svg>
                        <span wire:loading.remove wire:target="regenerate">Regenerate</span>
                        <span wire:loading wire:target="regenerate">Regenerating...</span>
                    </button>
                </div>

                <div class="space-y-6">
                    @foreach ($results as $platform => $group)
                        <div wire:key="platform-group-{{ $platform }}">
                            <div class="flex items-center gap-2 mb-3">
                                <x-platform-icon :platform="$platform" class="size-4 text-gray-500" />
                                <span class="text-sm font-bold text-gray-800 uppercase tracking-wide">{{ ucfirst($platform) }}</span>
                                <span class="h-px flex-1 bg-gray-200"></span>
                            </div>

                            @if ($group['status'] === 'failed')
                                <div class="bg-white rounded-2xl shadow-sm p-5 flex items-center justify-between gap-4 flex-wrap">
                                    <p class="text-red-500 text-sm">⚠️ Generation failed for {{ ucfirst($platform) }}. This is usually temporary — your topic, tone, and image (if any) are still filled in.</p>
                                    <button wire:click="regenerate" wire:loading.attr="disabled" wire:target="regenerate"
                                        class="text-sm px-4 py-1.5 border border-red-200 text-red-600 rounded-lg hover:bg-red-50 disabled:opacity-50 whitespace-nowrap">
                                        <span wire:loading.remove wire:target="regenerate">🔄 Try Again</span>
                                        <span wire:loading wire:target="regenerate">Retrying...</span>
                                    </button>
                                </div>
                            @else
                                <div class="space-y-4">
                                    @foreach ($group['variations'] as $i => $v)
                                        @php $key = $platform.'|'.$i; @endphp
                                        <div class="bg-white rounded-2xl shadow-sm p-5" x-data="{ copied: false }" wire:key="variation-{{ $platform }}-{{ $i }}">
                                            <div class="flex justify-between items-center mb-2">
                                                <span class="text-sm font-semibold text-red-600">Variation {{ $i + 1 }}</span>
                                                <span class="text-xs text-gray-400">{{ $v['character_count'] }} chars</span>
                                            </div>

                                            @if ($editingKey === $key)
                                                {{-- Edit mode --}}
                                                <textarea wire:model="editText" rows="4"
                                                    class="w-full rounded-lg border-gray-200 shadow-sm text-sm mb-2 focus:border-red-500 focus:ring-red-500"></textarea>
                                                <div class="flex gap-2">
                                                    <button wire:click="saveEdit"
                                                        class="text-sm px-4 py-1 bg-gradient-to-r from-red-600 to-pink-600 text-white rounded-lg hover:from-red-700 hover:to-pink-700">
                                                        ✓ Save
                                                    </button>
                                                    <button wire:click="cancelEdit"
                                                        class="text-sm px-4 py-1 border border-gray-200 rounded-lg hover:bg-gray-50">
                                                        ✕ Cancel
                                                    </button>
                                                </div>
                                            @else
                                                {{-- View mode --}}
                                                <p class="text-gray-800 whitespace-pre-line mb-2">{{ $v['post_text'] }}</p>
                                                <p class="text-red-500 text-sm mb-3">{{ $v['hashtags'] }}</p>

                                                <div class="flex gap-2 flex-wrap">
                                                    <button
                                                        x-on:click="navigator.clipboard.writeText(@js($v['post_text'] . "\n\n" . $v['hashtags'])); copied = true; setTimeout(() => copied = false, 2000)"
                                                        class="text-sm px-4 py-1 border border-gray-200 rounded-lg hover:bg-gray-50">
                                                        <span x-show="!copied">📋 Copy</span>
                                                        <span x-show="copied" class="text-green-600">✓ Copied!</span>
                                                    </button>

                                                    <button wire:click="startEdit('{{ $platform }}', {{ $i }})"
                                                        class="text-sm px-4 py-1 border border-gray-200 rounded-lg hover:bg-gray-50">
                                                        ✏️ Edit
                                                    </button>

                                                    @if (in_array($key, $savedKeys))
                                                        <span class="text-sm px-4 py-1 text-green-600">❤️ Saved</span>
                                                    @else
                                                        <button wire:click="save('{{ $platform }}', {{ $i }})"
                                                            class="text-sm px-4 py-1 border border-gray-200 rounded-lg hover:bg-gray-50">
                                                            🤍 Save
                                                        </button>
                                                    @endif
                                                </div>

                                                <x-post-actions :variation-id="$v['id']" :post-text="$v['post_text']" :hashtags="$v['hashtags']" :accounts="$this->socialAccounts" :images="$v['images'] ?? []" />
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- ============ RIGHT COLUMN ============ --}}
        <div class="space-y-6">
            {{-- Credits card --}}
            <div class="rounded-2xl bg-gradient-to-br from-red-600 to-pink-600 p-6 text-white relative overflow-hidden">
                <div class="flex items-center gap-1.5 text-sm font-semibold mb-4">
                    <svg class="size-4" fill="currentColor" viewBox="0 0 24 24"><path d="M13.5 2.25L3.75 13.5h6.75l-1.5 8.25 9.75-11.25h-6.75l1.5-8.25z"/></svg>
                    Credits
                </div>
                <p class="text-4xl font-bold mb-1">{{ $creditPool->credits }}</p>
                <p class="text-sm text-white/80 mb-4">Remaining Credits</p>

                <svg class="w-full h-10 mb-4 text-white/70" viewBox="0 0 200 40" fill="none" preserveAspectRatio="none">
                    <path d="M0 30 Q 30 32 50 22 T 100 18 T 150 8 T 200 4" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                </svg>

                <a href="{{ route('buy-credits') }}" wire:navigate
                   class="flex items-center justify-center w-full rounded-lg bg-white text-red-600 font-semibold text-sm px-4 py-2.5 hover:bg-white/90 transition">
                    Upgrade Plan
                </a>
            </div>

            {{-- Post Preview card --}}
            @php
                $previewPlatform = null;
                $previewIndex = null;
                $previewVariation = null;

                foreach ($results as $plat => $grp) {
                    if (($grp['status'] ?? null) !== 'failed' && ! empty($grp['variations'])) {
                        $previewPlatform = $plat;
                        $previewIndex = 0;
                        $previewVariation = $grp['variations'][0];
                        break;
                    }
                }

                $previewKey = $previewPlatform !== null ? $previewPlatform.'|'.$previewIndex : null;
            @endphp

            <div class="bg-white rounded-2xl shadow-sm p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-semibold text-gray-800">Post Preview</h3>
                    <span class="text-red-500">✨</span>
                </div>

                @if ($previewVariation)
                    <div class="rounded-xl border border-gray-100 p-4" x-data="{ copied: false }">
                        <div class="flex items-center gap-2 mb-3">
                            <x-platform-icon :platform="$previewPlatform" class="size-4 text-gray-600" />
                            <span class="text-sm font-semibold text-gray-800">{{ ucfirst($previewPlatform) }}</span>
                        </div>

                        <p class="text-sm text-gray-800 whitespace-pre-line mb-2">{{ $previewVariation['post_text'] }}</p>
                        <p class="text-sm text-red-500 mb-4">{{ $previewVariation['hashtags'] }}</p>

                        <div class="flex items-center gap-2">
                            <button
                                x-on:click="navigator.clipboard.writeText(@js($previewVariation['post_text'] . "\n\n" . $previewVariation['hashtags'])); copied = true; setTimeout(() => copied = false, 2000)"
                                class="inline-flex items-center gap-1 text-xs px-3 py-1.5 rounded-lg bg-gray-100 text-gray-700 hover:bg-gray-200">
                                <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.666 3.888A2.25 2.25 0 0013.5 2.25h-3c-1.03 0-1.9.693-2.166 1.638m7.332 0c.055.194.084.4.084.612v0a.75.75 0 01-.75.75H9a.75.75 0 01-.75-.75v0c0-.212.03-.418.084-.612m7.332 0c.646.049 1.288.11 1.927.184 1.1.128 1.907 1.077 1.907 2.185V19.5a2.25 2.25 0 01-2.25 2.25H6.75A2.25 2.25 0 014.5 19.5V6.257c0-1.108.806-2.057 1.907-2.185a48.208 48.208 0 011.927-.184" />
                                </svg>
                                <span x-show="!copied">Copy</span>
                                <span x-show="copied" class="text-green-600">Copied!</span>
                            </button>

                            <button wire:click="startEdit('{{ $previewPlatform }}', {{ $previewIndex }})"
                                class="inline-flex items-center gap-1 text-xs px-3 py-1.5 rounded-lg bg-gray-100 text-gray-700 hover:bg-gray-200">
                                <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125" />
                                </svg>
                                Edit
                            </button>

                            @if (in_array($previewKey, $savedKeys))
                                <span class="inline-flex items-center gap-1 text-xs px-3 py-1.5 rounded-lg text-green-600">
                                    ❤️ Saved
                                </span>
                            @else
                                <button wire:click="save('{{ $previewPlatform }}', {{ $previewIndex }})"
                                    class="inline-flex items-center gap-1 text-xs px-3 py-1.5 rounded-lg bg-gray-100 text-gray-700 hover:bg-gray-200">
                                    <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.593 3.322c1.1.128 1.907 1.077 1.907 2.185V21L12 17.25 4.5 21V5.507c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0111.186 0z" />
                                    </svg>
                                    Save
                                </button>
                            @endif
                        </div>
                    </div>
                @else
                    <div class="rounded-xl border border-dashed border-gray-200 p-6 text-center">
                        <p class="text-sm text-gray-400">Your generated post will appear here once you generate.</p>
                    </div>
                @endif
            </div>

            {{-- Recent Generations --}}
            <div class="bg-white rounded-2xl shadow-sm p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-semibold text-gray-800">Recent Generations</h3>
                    <a href="{{ route('history') }}" wire:navigate class="text-sm font-medium text-red-600 hover:text-red-700">View all</a>
                </div>

                @if ($this->recentGenerations->isEmpty())
                    <p class="text-sm text-gray-400">No generations yet — create your first post above.</p>
                @else
                    <div class="space-y-3 mb-4">
                        @foreach ($this->recentGenerations as $g)
                            <div class="flex items-center gap-3" wire:key="recent-{{ $g->id }}">
                                <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-red-50 text-red-500">
                                    <x-platform-icon :platform="$g->platform" class="size-4" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium text-gray-800 truncate">{{ $g->topic !== '' ? \Illuminate\Support\Str::limit($g->topic, 28) : ucfirst($g->platform).' Post' }}</p>
                                </div>
                                <span class="text-xs text-gray-400 whitespace-nowrap">{{ $g->created_at->diffForHumans() }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif

                <a href="{{ route('history') }}" wire:navigate
                   class="flex items-center justify-center gap-1.5 w-full rounded-lg border border-gray-200 text-sm font-medium text-gray-700 px-4 py-2 hover:bg-gray-50 transition">
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    View All History
                </a>
            </div>
        </div>
    </div>
</div>

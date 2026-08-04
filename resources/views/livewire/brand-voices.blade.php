<div class="space-y-6">
    <x-ps.page-header icon="🎙️" title="Brand Voice" subtitle="Define your brand's voice once — PostSpark applies it to every generation automatically.">
        <x-slot:actions>
            <x-ps.button wire:click="openForm">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                New Brand Voice
            </x-ps.button>
        </x-slot:actions>
    </x-ps.page-header>

    @php
        $contextLabel = auth()->user()->creditPool() instanceof \App\Models\Team
            ? auth()->user()->creditPool()->name
            : 'Personal';
    @endphp
    <p class="text-xs text-gray-400 -mt-4">
        Showing brand voices for: <span class="font-semibold text-gray-600">{{ $contextLabel }}</span>
        — switch workspace from the navbar to manage another context's brand voices.
    </p>

    {{-- Create/Edit form --}}
    @if ($showForm)
        <x-ps.card>
            <h3 class="text-sm font-semibold text-gray-800 mb-4">{{ $editingId ? 'Edit brand voice' : 'Create a brand voice' }}</h3>

            <form wire:submit="save" class="space-y-5">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Name</label>
                        <input type="text" wire:model="name"
                            class="w-full rounded-lg border-gray-200 shadow-sm text-sm focus:border-red-500 focus:ring-red-500"
                            placeholder="e.g. Playful &amp; Direct">
                        @error('name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Description (optional)</label>
                        <input type="text" wire:model="description"
                            class="w-full rounded-lg border-gray-200 shadow-sm text-sm focus:border-red-500 focus:ring-red-500"
                            placeholder="Short note shown on the card">
                        @error('description') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                {{-- Personality traits (chips) --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Personality Traits</label>
                    <p class="text-xs text-gray-400 mb-2">e.g. Witty, Confident, Friendly, No corporate jargon</p>

                    <div class="flex flex-wrap gap-2 mb-2">
                        @foreach ($personalityTraits as $i => $trait)
                            <span wire:key="trait-{{ $i }}"
                                class="inline-flex items-center gap-1.5 text-sm font-medium pl-3 pr-1.5 py-1 rounded-full bg-red-50 text-red-600">
                                {{ $trait }}
                                <button type="button" wire:click="removeTrait({{ $i }})" class="rounded-full hover:bg-red-100 p-0.5">
                                    <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </span>
                        @endforeach
                    </div>

                    <div class="flex gap-2">
                        <input type="text" wire:model="newTrait" wire:keydown.enter.prevent="addTrait"
                            class="w-full rounded-lg border-gray-200 shadow-sm text-sm focus:border-red-500 focus:ring-red-500"
                            placeholder="Type a trait and press Enter">
                        <button type="button" wire:click="addTrait"
                            class="flex-shrink-0 px-4 py-1.5 rounded-lg border border-gray-200 text-sm font-medium text-gray-700 hover:bg-gray-50">
                            Add
                        </button>
                    </div>
                    @error('personalityTraits') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    @error('personalityTraits.*') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Things to Avoid (optional)</label>
                    <textarea wire:model="thingsToAvoid" rows="3"
                        class="w-full rounded-lg border-gray-200 shadow-sm text-sm focus:border-red-500 focus:ring-red-500"
                        placeholder="e.g. Corporate jargon, exclamation-point overload, generic stock phrases"></textarea>
                    @error('thingsToAvoid') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- Sample posts --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Sample Posts (optional)</label>
                    <p class="text-xs text-gray-400 mb-2">Paste 2-3 examples of how your brand normally writes — used to guide the AI's style.</p>

                    <div class="space-y-2">
                        @foreach ($samplePosts as $i => $post)
                            <div class="flex items-start gap-2" wire:key="sample-{{ $i }}">
                                <span class="flex-shrink-0 size-8 flex items-center justify-center rounded-lg bg-gray-50 text-xs font-semibold text-gray-400 mt-0.5">{{ $i + 1 }}</span>
                                <textarea wire:model="samplePosts.{{ $i }}" rows="2"
                                    class="w-full rounded-lg border-gray-200 shadow-sm text-sm focus:border-red-500 focus:ring-red-500"
                                    placeholder="Paste an example post..."></textarea>
                                <button type="button" wire:click="removeSamplePost({{ $i }})"
                                    @if (count($samplePosts) <= 1) disabled @endif
                                    class="flex-shrink-0 size-8 flex items-center justify-center rounded-lg border border-gray-200 text-gray-400 hover:bg-gray-50 hover:text-red-500 disabled:opacity-40 disabled:hover:text-gray-400 mt-0.5">
                                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>
                        @endforeach
                    </div>
                    @error('samplePosts.*') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror

                    <button type="button" wire:click="addSamplePost"
                        @if (count($samplePosts) >= \App\Livewire\BrandVoices::MAX_SAMPLE_POSTS) disabled @endif
                        class="inline-flex items-center gap-1.5 text-sm font-semibold text-red-600 hover:text-red-700 disabled:opacity-40 disabled:hover:text-red-600 mt-2">
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        Add Another Example
                    </button>
                </div>

                <div class="flex gap-2">
                    <x-ps.button type="submit">{{ $editingId ? 'Save Changes' : 'Create Brand Voice' }}</x-ps.button>
                    <x-ps.button type="button" variant="secondary" wire:click="cancelForm">Cancel</x-ps.button>
                </div>
            </form>
        </x-ps.card>
    @endif

    {{-- Saved brand voices --}}
    @if ($voices->isEmpty())
        <x-ps.card class="text-center text-gray-500">
            You haven't created a brand voice yet. Click "New Brand Voice" above to define how your brand sounds.
        </x-ps.card>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($voices as $voice)
                <x-ps.card wire:key="voice-{{ $voice->id }}" class="flex flex-col {{ $voice->is_active ? 'ring-2 ring-red-500' : '' }}">
                    <div class="flex items-start justify-between gap-2 mb-2">
                        <h4 class="font-semibold text-gray-900">{{ $voice->name }}</h4>
                        @if ($voice->is_active)
                            <x-ps.badge status="active">Active</x-ps.badge>
                        @endif
                    </div>

                    @if ($voice->description)
                        <p class="text-sm text-gray-500 mb-3">{{ $voice->description }}</p>
                    @endif

                    <div class="flex flex-wrap gap-1.5 mb-3">
                        @foreach (array_filter(array_map('trim', explode(',', $voice->personality_traits))) as $trait)
                            <span class="text-xs font-medium px-2.5 py-1 rounded-full bg-gray-100 text-gray-600">{{ $trait }}</span>
                        @endforeach
                    </div>

                    @if ($voice->things_to_avoid)
                        <p class="text-xs text-gray-400 mb-3">
                            <span class="font-semibold text-gray-500">Avoids:</span> {{ \Illuminate\Support\Str::limit($voice->things_to_avoid, 80) }}
                        </p>
                    @endif

                    @if (! empty($voice->sample_posts))
                        <p class="text-xs text-gray-400 mb-4">{{ count($voice->sample_posts) }} sample post{{ count($voice->sample_posts) === 1 ? '' : 's' }} provided</p>
                    @endif

                    <div class="flex-1"></div>

                    <div class="flex flex-wrap items-center gap-2 pt-3 mt-1 border-t border-gray-100">
                        @if ($voice->is_active)
                            <button wire:click="deactivate({{ $voice->id }})"
                                class="text-sm px-3 py-1.5 rounded-lg border border-gray-200 text-gray-600 hover:bg-gray-50">
                                Deactivate
                            </button>
                        @else
                            <button wire:click="setActive({{ $voice->id }})"
                                class="text-sm px-3 py-1.5 rounded-lg bg-gradient-to-r from-red-600 to-pink-600 text-white font-semibold shadow-sm shadow-red-600/20 hover:from-red-700 hover:to-pink-700">
                                Set as Active
                            </button>
                        @endif

                        <button wire:click="openForm({{ $voice->id }})"
                            class="text-sm px-3 py-1.5 rounded-lg border border-gray-200 text-gray-600 hover:bg-gray-50">
                            Edit
                        </button>

                        <button wire:click="delete({{ $voice->id }})"
                            wire:confirm="Delete the '{{ $voice->name }}' brand voice?"
                            class="ml-auto p-1.5 rounded-lg text-gray-400 hover:text-red-600 hover:bg-red-50 transition">
                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                            </svg>
                        </button>
                    </div>
                </x-ps.card>
            @endforeach
        </div>
    @endif
</div>

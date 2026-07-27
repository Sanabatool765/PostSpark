<div class="space-y-6">
    <x-ps.page-header icon="🧩" title="Templates" subtitle="Quick-start prompts to speed up your post generation.">
        <x-slot:actions>
            <x-ps.button wire:click="openForm">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                New Template
            </x-ps.button>
        </x-slot:actions>
    </x-ps.page-header>

    {{-- New template form --}}
    @if ($showForm)
        <x-ps.card>
            <h3 class="text-sm font-semibold text-gray-800 mb-4">Create a custom template</h3>

            <form wire:submit="save" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Name</label>
                        <input type="text" wire:model="name"
                            class="w-full rounded-lg border-gray-200 shadow-sm text-sm focus:border-red-500 focus:ring-red-500"
                            placeholder="e.g. Flash Sale Announcement">
                        @error('name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Category</label>
                        <select wire:model="category" class="w-full rounded-lg border-gray-200 shadow-sm text-sm focus:border-red-500 focus:ring-red-500">
                            @foreach ($categories as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('category') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Description (optional)</label>
                    <input type="text" wire:model="description"
                        class="w-full rounded-lg border-gray-200 shadow-sm text-sm focus:border-red-500 focus:ring-red-500"
                        placeholder="Short summary shown on the template card">
                    @error('description') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Base prompt</label>
                    <textarea wire:model="prompt_starter" rows="3"
                        class="w-full rounded-lg border-gray-200 shadow-sm text-sm focus:border-red-500 focus:ring-red-500"
                        placeholder="e.g. Announcing [topic] — here's why it matters for [audience]..."></textarea>
                    @error('prompt_starter') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Suggested tone (optional)</label>
                        <select wire:model="suggested_tone" class="w-full rounded-lg border-gray-200 shadow-sm text-sm focus:border-red-500 focus:ring-red-500">
                            <option value="">No preference</option>
                            @foreach ($tones as $t)
                                <option value="{{ $t }}">{{ ucfirst($t) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Suggested platform (optional)</label>
                        <select wire:model="suggested_platform" class="w-full rounded-lg border-gray-200 shadow-sm text-sm focus:border-red-500 focus:ring-red-500">
                            <option value="">No preference</option>
                            @foreach ($platformOptions as $p)
                                <option value="{{ $p }}">{{ ucfirst($p) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="flex gap-2">
                    <x-ps.button type="submit">Save Template</x-ps.button>
                    <x-ps.button type="button" variant="secondary" wire:click="cancelForm">Cancel</x-ps.button>
                </div>
            </form>
        </x-ps.card>
    @endif

    {{-- System templates --}}
    <div>
        <h3 class="font-semibold text-gray-800 mb-3">Quick Templates</h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($systemTemplates as $template)
                <x-ps.card wire:key="system-template-{{ $template->id }}" class="flex flex-col">
                    <div class="flex items-center gap-2 mb-2">
                        <span class="text-2xl leading-none">{{ $template->icon }}</span>
                        <h4 class="font-semibold text-gray-900">{{ $template->name }}</h4>
                    </div>
                    <p class="text-sm text-gray-500 flex-1 mb-4">{{ $template->description ?? 'Quick-start prompt scaffold.' }}</p>
                    <a href="{{ route('generator', ['template' => $template->id]) }}" wire:navigate
                       class="inline-flex items-center justify-center gap-2 rounded-lg text-sm font-semibold px-4 py-2.5 bg-gradient-to-r from-red-600 to-pink-600 text-white shadow-sm shadow-red-600/20 hover:from-red-700 hover:to-pink-700 transition">
                        Use Template
                    </a>
                </x-ps.card>
            @endforeach
        </div>
    </div>

    {{-- User's custom templates --}}
    <div>
        <h3 class="font-semibold text-gray-800 mb-3">My Templates</h3>

        @if ($myTemplates->isEmpty())
            <x-ps.card class="text-center text-gray-500">
                You haven't created any custom templates yet. Click "New Template" above to add one.
            </x-ps.card>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach ($myTemplates as $template)
                    <x-ps.card wire:key="my-template-{{ $template->id }}" class="flex flex-col">
                        <div class="flex items-center justify-between mb-2">
                            <div class="flex items-center gap-2">
                                <span class="text-2xl leading-none">{{ $template->icon }}</span>
                                <h4 class="font-semibold text-gray-900">{{ $template->name }}</h4>
                            </div>
                            <button wire:click="delete({{ $template->id }})"
                                wire:confirm="Delete the '{{ $template->name }}' template?"
                                class="p-1.5 rounded-lg text-gray-400 hover:text-red-600 hover:bg-red-50 transition">
                                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                </svg>
                            </button>
                        </div>
                        <p class="text-sm text-gray-500 flex-1 mb-4">{{ $template->description ?? 'Custom template.' }}</p>
                        <a href="{{ route('generator', ['template' => $template->id]) }}" wire:navigate
                           class="inline-flex items-center justify-center gap-2 rounded-lg text-sm font-semibold px-4 py-2.5 bg-gradient-to-r from-red-600 to-pink-600 text-white shadow-sm shadow-red-600/20 hover:from-red-700 hover:to-pink-700 transition">
                            Use Template
                        </a>
                    </x-ps.card>
                @endforeach
            </div>
        @endif
    </div>
</div>

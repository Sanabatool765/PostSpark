<div class="p-6 lg:p-8 max-w-6xl mx-auto w-full">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-50">Templates</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Manage quick-start templates available in the Generator.</p>
    </div>

    @if ($successMessage)
        <div class="mb-4 p-3 bg-green-50 dark:bg-green-500/10 border border-green-200 dark:border-green-500/30 rounded-md text-green-700 dark:text-green-400 text-sm">{{ $successMessage }}</div>
    @endif

    <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm ring-1 ring-gray-100 dark:ring-gray-800 p-6 mb-6">
        <h3 class="font-semibold text-gray-700 dark:text-gray-200 mb-4">{{ $editingId ? 'Edit Template' : 'New Template' }}</h3>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Name</label>
                <input type="text" wire:model="name" class="w-full border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 rounded-md shadow-sm">
                @error('name') <p class="text-red-500 dark:text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Icon (emoji)</label>
                <input type="text" wire:model="icon" maxlength="10" placeholder="🚀"
                       class="w-full border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 rounded-md shadow-sm">
                @error('icon') <p class="text-red-500 dark:text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Suggested Tone</label>
                <select wire:model="suggested_tone" class="w-full border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 rounded-md shadow-sm">
                    <option value="">— None —</option>
                    @foreach ($tones as $t)
                        <option value="{{ $t }}">{{ ucfirst($t) }}</option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Suggested Platform</label>
                <select wire:model="suggested_platform" class="w-full border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 rounded-md shadow-sm">
                    <option value="">— None —</option>
                    @foreach ($platforms as $p)
                        <option value="{{ $p }}">{{ ucfirst($p) }}</option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Prompt Starter</label>
                <textarea wire:model="prompt_starter" rows="3" class="w-full border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 rounded-md shadow-sm"></textarea>
                @error('prompt_starter') <p class="text-red-500 dark:text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="flex gap-2 mt-4">
            <button wire:click="save" class="px-5 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700">
                {{ $editingId ? 'Update Template' : 'Create Template' }}
            </button>
            @if ($editingId)
                <button wire:click="cancelEdit" class="px-5 py-2 border border-gray-300 dark:border-gray-700 dark:text-gray-300 rounded-md hover:bg-gray-50 dark:hover:bg-gray-800">Cancel</button>
            @endif
        </div>
    </div>

    <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm ring-1 ring-gray-100 dark:ring-gray-800 divide-y divide-gray-100 dark:divide-gray-800">
        @forelse ($templates as $template)
            <div class="p-4 flex justify-between items-center" wire:key="template-{{ $template->id }}">
                <div>
                    <p class="font-medium text-gray-800 dark:text-gray-100">{{ $template->icon }} {{ $template->name }}</p>
                    <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">
                        {{ $template->suggested_tone ? ucfirst($template->suggested_tone) : '—' }} ·
                        {{ $template->suggested_platform ? ucfirst($template->suggested_platform) : '—' }}
                    </p>
                </div>
                <div class="flex gap-2">
                    <button wire:click="edit({{ $template->id }})" class="text-xs px-3 py-1 border border-gray-300 dark:border-gray-700 dark:text-gray-300 rounded-md hover:bg-gray-50 dark:hover:bg-gray-800">
                        ✏️ Edit
                    </button>
                    <button wire:click="delete({{ $template->id }})"
                            wire:confirm="Delete '{{ $template->name }}'? This cannot be undone."
                            class="text-xs px-3 py-1 border border-red-200 dark:border-red-500/30 text-red-600 dark:text-red-400 rounded-md hover:bg-red-50 dark:hover:bg-red-500/10">
                        🗑️ Delete
                    </button>
                </div>
            </div>
        @empty
            <div class="p-8 text-center text-gray-400 dark:text-gray-500">No templates yet.</div>
        @endforelse
    </div>

    <div class="mt-4">
        {{ $templates->links() }}
    </div>
</div>

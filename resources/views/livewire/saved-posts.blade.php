<div class="space-y-6">
    <x-ps.page-header icon="❤️" title="Saved Posts" subtitle="Your bookmarked captions, ready to copy, schedule, or reuse.">
        <x-slot:actions>
            <x-ps.button variant="secondary" wire:click="exportCsv">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 12m0 0l4.5-4.5M12 12V3" />
                </svg>
                Export CSV
            </x-ps.button>
        </x-slot:actions>
    </x-ps.page-header>

    {{-- Tabs --}}
    <div class="flex gap-2">
        <button wire:click="switchTab('all')"
            class="text-sm font-medium px-4 py-2 rounded-lg border transition {{ $tab === 'all' ? 'bg-gradient-to-r from-red-600 to-pink-600 text-white border-transparent' : 'bg-white border-gray-200 text-gray-600 hover:bg-gray-50' }}">
            All Saved
        </button>
        <button wire:click="switchTab('scheduled')"
            class="inline-flex items-center gap-1.5 text-sm font-medium px-4 py-2 rounded-lg border transition {{ $tab === 'scheduled' ? 'bg-gradient-to-r from-red-600 to-pink-600 text-white border-transparent' : 'bg-white border-gray-200 text-gray-600 hover:bg-gray-50' }}">
            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
            </svg>
            Scheduled
        </button>
    </div>

    @if ($tab === 'scheduled')
        <div class="p-3 bg-amber-50 border border-amber-200 rounded-xl">
            <p class="text-amber-700 text-sm">
                📌 Reminder only — PostSpark doesn't auto-publish to social media. You'll need to post these manually when the time comes.
            </p>
        </div>
    @endif

    @if ($posts->count())
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            @foreach ($posts as $post)
                <x-ps.card padding="p-5" x-data="{ copied: false }" wire:key="saved-{{ $post->id }}">
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center gap-2">
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-red-50 text-red-500">
                                <x-platform-icon :platform="$post->platform" class="size-4" />
                            </span>
                            <span class="text-xs text-gray-400">
                                {{ ucfirst($post->tone) }} · {{ ucfirst($post->platform) }} · {{ $post->created_at->diffForHumans() }}
                            </span>
                        </div>
                        @if ($post->scheduled_at)
                            <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-amber-50 text-amber-600 whitespace-nowrap">
                                🗓 {{ $post->scheduled_at->format('M j, Y g:i A') }}
                            </span>
                        @endif
                    </div>

                    <p class="text-gray-800 whitespace-pre-line mb-2 text-sm">{{ $post->post_text }}</p>
                    <p class="text-red-500 text-sm mb-4">{{ $post->hashtags }}</p>

                    @if ($schedulingId === $post->id)
                        <div class="flex flex-wrap items-center gap-2 mb-3 p-3 bg-gray-50 rounded-lg">
                            <input type="datetime-local" wire:model="scheduleDate"
                                class="text-sm border-gray-300 rounded-lg shadow-sm focus:border-red-500 focus:ring-red-500">
                            <x-ps.button wire:click="saveSchedule" class="!px-3 !py-1.5 !text-xs">✓ Confirm</x-ps.button>
                            <x-ps.button variant="secondary" wire:click="cancelSchedule" class="!px-3 !py-1.5 !text-xs">✕ Cancel</x-ps.button>
                            @error('scheduleDate') <p class="text-red-500 text-xs w-full">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    <div class="flex gap-2 flex-wrap">
                        <button
                            x-on:click="navigator.clipboard.writeText(@js($post->post_text . "\n\n" . $post->hashtags)); copied = true; setTimeout(() => copied = false, 2000)"
                            class="text-xs px-3 py-1.5 border border-gray-200 rounded-lg hover:bg-gray-50">
                            <span x-show="!copied">📋 Copy</span>
                            <span x-show="copied" class="text-green-600">✓ Copied!</span>
                        </button>

                        @if ($schedulingId !== $post->id)
                            <button wire:click="startSchedule({{ $post->id }})" class="text-xs px-3 py-1.5 border border-gray-200 rounded-lg hover:bg-gray-50">
                                🗓 {{ $post->scheduled_at ? 'Reschedule' : 'Schedule' }}
                            </button>
                        @endif

                        @if ($post->scheduled_at)
                            <button wire:click="clearSchedule({{ $post->id }})" class="text-xs px-3 py-1.5 border border-gray-200 rounded-lg hover:bg-gray-50">
                                🚫 Clear Schedule
                            </button>
                        @endif

                        <button wire:click="delete({{ $post->id }})"
                            wire:confirm="Delete this saved post?"
                            class="text-xs px-3 py-1.5 border border-red-200 text-red-500 rounded-lg hover:bg-red-50">
                            🗑️ Delete
                        </button>
                    </div>
                </x-ps.card>
            @endforeach
        </div>

        <div>
            {{ $posts->links() }}
        </div>
    @else
        <x-ps.card class="text-center text-gray-500">
            @if ($tab === 'scheduled')
                No scheduled posts yet. Open a saved post and hit 🗓 Schedule to add one.
            @else
                No saved posts yet. <a href="{{ route('generator') }}" class="text-red-600 font-medium hover:underline" wire:navigate>Generate a post and hit 🤍 Save →</a>
            @endif
        </x-ps.card>
    @endif
</div>

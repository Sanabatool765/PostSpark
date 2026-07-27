@php $isEditing = $editingPostId === $post->id; @endphp

<div class="rounded-xl border border-gray-100 p-4" x-data="{ copied: false }" wire:key="day-post-{{ $post->id }}">
    <div class="flex items-center justify-between mb-2">
        <div class="flex items-center gap-2">
            <span class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-red-50 text-red-500">
                <x-platform-icon :platform="$post->platform" class="size-3.5" />
            </span>
            <span class="text-xs text-gray-400">
                {{ ucfirst($post->platform) }} · {{ $post->scheduled_at?->format('g:i A') }}
            </span>
        </div>
        <span class="text-[10px] font-semibold uppercase tracking-wide px-2 py-0.5 rounded-full bg-pink-50 text-red-600">
            {{ ucfirst($post->status) }}
        </span>
    </div>

    @if ($isEditing)
        <textarea wire:model="editText" rows="4"
            class="w-full rounded-lg border-gray-200 shadow-sm text-sm mb-2 focus:border-red-500 focus:ring-red-500"></textarea>
        <div class="flex gap-2">
            <x-ps.button wire:click="saveEditPost" class="!px-3 !py-1.5 !text-xs">✓ Save</x-ps.button>
            <x-ps.button variant="secondary" wire:click="cancelEditPost" class="!px-3 !py-1.5 !text-xs">✕ Cancel</x-ps.button>
        </div>
    @else
        <p class="text-sm text-gray-800 whitespace-pre-line mb-2">{{ $post->post_text }}</p>
        <p class="text-sm text-red-500 mb-3">{{ $post->hashtags }}</p>

        <div class="flex gap-2 flex-wrap">
            <button
                x-on:click="navigator.clipboard.writeText(@js($post->post_text . "\n\n" . $post->hashtags)); copied = true; setTimeout(() => copied = false, 2000)"
                class="text-xs px-3 py-1.5 border border-gray-200 rounded-lg hover:bg-gray-50">
                <span x-show="!copied">📋 Copy</span>
                <span x-show="copied" class="text-green-600">✓ Copied!</span>
            </button>

            <button wire:click="exportPost({{ $post->id }})" class="text-xs px-3 py-1.5 border border-gray-200 rounded-lg hover:bg-gray-50">
                ⬇️ Export
            </button>

            <button wire:click="startEditPost({{ $post->id }})" class="text-xs px-3 py-1.5 border border-gray-200 rounded-lg hover:bg-gray-50">
                ✏️ Edit
            </button>

            <button wire:click="unschedulePost({{ $post->id }})"
                wire:confirm="Unschedule this post? It'll move back to drafts."
                class="text-xs px-3 py-1.5 border border-red-200 text-red-500 rounded-lg hover:bg-red-50">
                🚫 Unschedule
            </button>
        </div>
    @endif
</div>

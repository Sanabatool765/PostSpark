<div class="space-y-6">
    <x-ps.page-header icon="👥" title="Teams" subtitle="Collaborate and share a credit pool with your team." />

    <x-ps.card>
        <h3 class="text-sm font-semibold text-gray-800 mb-3">Create a new team</h3>
        <form wire:submit="createTeam" class="flex gap-2">
            <input type="text" wire:model="name" placeholder="Team name"
                class="flex-1 border-gray-300 rounded-lg shadow-sm text-sm focus:border-red-500 focus:ring-red-500">
            <x-ps.button type="submit">Create Team</x-ps.button>
        </form>
        @error('name') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
    </x-ps.card>

    <div>
        <h3 class="font-semibold text-gray-800 mb-3">Your teams</h3>

        @if ($teams->count())
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @foreach ($teams as $team)
                    <a href="{{ route('teams.show', $team) }}" wire:navigate wire:key="team-{{ $team->id }}">
                        <x-ps.card class="hover:shadow-md transition">
                            <div class="flex justify-between items-center gap-3">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 mb-1">
                                        <p class="font-semibold text-gray-800 truncate">{{ $team->name }}</p>
                                        <span class="text-[10px] font-semibold uppercase tracking-wide px-2 py-0.5 rounded-full {{ $team->pivot->role === 'owner' ? 'bg-red-50 text-red-600' : 'bg-gray-100 text-gray-500' }}">
                                            {{ $team->pivot->role === 'owner' ? 'Owner' : 'Member' }}
                                        </span>
                                    </div>
                                    <p class="text-xs text-gray-400">
                                        {{ $team->members()->count() }} member{{ $team->members()->count() === 1 ? '' : 's' }}
                                        · ⚡ {{ $team->credits }} credits
                                    </p>
                                </div>
                                <svg class="size-5 text-gray-300 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                                </svg>
                            </div>
                        </x-ps.card>
                    </a>
                @endforeach
            </div>
        @else
            <x-ps.card class="text-center text-gray-500">
                You're not part of any teams yet. Create one above to start collaborating.
            </x-ps.card>
        @endif
    </div>
</div>

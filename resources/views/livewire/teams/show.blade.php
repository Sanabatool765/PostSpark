<div class="space-y-6">
    <div>
        <a href="{{ route('teams.index') }}" wire:navigate class="inline-flex items-center gap-1 text-sm text-gray-400 hover:text-gray-600">
            <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            Teams
        </a>
        <h1 class="text-2xl font-bold text-gray-900 mt-1">👥 {{ $team->name }}</h1>
    </div>

    <div class="grid md:grid-cols-3 gap-4">
        <x-ps.gradient-banner class="md:col-span-1">
            <div class="flex items-center gap-1.5 text-sm font-semibold mb-3">
                <svg class="size-4" fill="currentColor" viewBox="0 0 24 24"><path d="M13.5 2.25L3.75 13.5h6.75l-1.5 8.25 9.75-11.25h-6.75l1.5-8.25z"/></svg>
                Team Credits
            </div>
            <p class="text-4xl font-bold mb-2">{{ $team->credits }}</p>
            <p class="text-xs text-white/80">Shared pool — every member's generations made in this team's context draw from here.</p>
        </x-ps.gradient-banner>

        <x-ps.card class="md:col-span-2">
            <p class="text-xs text-gray-400 mb-1">Owner</p>
            <p class="font-medium text-gray-800">{{ $team->owner->name ?? 'Removed user' }}</p>
            <p class="text-xs text-gray-400 mt-3 mb-1">Your role</p>
            <p class="font-medium text-gray-800">{{ ucfirst(auth()->user()->roleIn($team)) }}</p>
        </x-ps.card>
    </div>

    @if ($this->isOwner())
        <x-ps.card>
            <h3 class="text-sm font-semibold text-gray-800 mb-3">Invite a member</h3>
            <form wire:submit="invite" class="flex gap-2">
                <input type="email" wire:model="inviteEmail" placeholder="teammate@example.com"
                    class="flex-1 border-gray-300 rounded-lg shadow-sm text-sm focus:border-red-500 focus:ring-red-500">
                <x-ps.button type="submit">Invite</x-ps.button>
            </form>
            @error('inviteEmail') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
            @if ($inviteMessage)
                <p class="text-sm mt-2 {{ $inviteMessageType === 'success' ? 'text-green-600' : 'text-red-500' }}">
                    {{ $inviteMessage }}
                </p>
            @endif
            <p class="text-xs text-gray-400 mt-2">
                The invitee must already have a PostSpark account. We'll email them and they can accept or decline from their Dashboard.
            </p>
        </x-ps.card>
    @endif

    @if ($this->isOwner() && $pendingInvitations->count())
        <x-ps.card padding="p-0">
            <div class="p-4 border-b border-gray-100">
                <h3 class="text-sm font-semibold text-gray-800">Pending Invites</h3>
            </div>
            <div class="divide-y divide-gray-100">
                @foreach ($pendingInvitations as $invitation)
                    <div class="p-4 flex justify-between items-center" wire:key="invite-{{ $invitation->id }}">
                        <div>
                            <p class="font-medium text-gray-800 text-sm">{{ $invitation->user->name ?? $invitation->email }}</p>
                            <p class="text-xs text-gray-400">{{ $invitation->email }} · invited {{ $invitation->created_at->diffForHumans() }}</p>
                        </div>
                        <button wire:click="cancelInvitation({{ $invitation->id }})"
                            class="text-xs px-3 py-1.5 border border-gray-200 rounded-lg hover:bg-gray-50">
                            Cancel
                        </button>
                    </div>
                @endforeach
            </div>
        </x-ps.card>
    @endif

    <x-ps.card padding="p-0">
        <div class="p-4 border-b border-gray-100">
            <h3 class="text-sm font-semibold text-gray-800">Members</h3>
        </div>
        <div class="divide-y divide-gray-100">
            @foreach ($members as $member)
                <div class="p-4 flex justify-between items-center" wire:key="member-{{ $member->id }}">
                    <div class="flex items-center gap-3">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-red-500 to-pink-600 text-white text-xs font-semibold">
                            {{ strtoupper(substr($member->name, 0, 1)) }}
                        </span>
                        <div>
                            <p class="font-medium text-gray-800 text-sm">{{ $member->name }}</p>
                            <p class="text-xs text-gray-400">{{ $member->email }}</p>
                        </div>
                        @if ($team->canManageMembers(auth()->user()) && $member->id !== $team->owner_id)
                            <select x-on:change="$wire.updateRole({{ $member->id }}, $event.target.value)"
                                    class="text-xs font-medium border-gray-200 rounded-lg shadow-sm focus:border-red-500 focus:ring-red-500">
                                <option value="member" @selected($member->pivot->role === 'member')>Member</option>
                                <option value="admin" @selected($member->pivot->role === 'admin')>Admin</option>
                            </select>
                        @else
                            <span class="text-[10px] font-semibold uppercase tracking-wide px-2 py-0.5 rounded-full {{ $member->pivot->role === 'owner' ? 'bg-red-50 text-red-600' : 'bg-gray-100 text-gray-500' }}">
                                {{ ucfirst($member->pivot->role) }}
                            </span>
                        @endif
                    </div>
                    @if ($this->isOwner() && $member->id !== $team->owner_id)
                        <button wire:click="removeMember({{ $member->id }})"
                            wire:confirm="Remove {{ $member->name }} from {{ $team->name }}?"
                            class="text-xs px-3 py-1.5 border border-red-200 text-red-600 rounded-lg hover:bg-red-50">
                            Remove
                        </button>
                    @endif
                </div>
            @endforeach
        </div>
    </x-ps.card>
</div>

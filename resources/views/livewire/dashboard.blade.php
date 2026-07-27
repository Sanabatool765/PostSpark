<div class="space-y-6">
    <x-ps.page-header
        icon="👋"
        :title="'Welcome back, '.auth()->user()->name"
        subtitle="Here's what's happening with your posts today." />

    {{-- Pending team invitations --}}
    @if ($pendingInvitations->count())
        <div class="space-y-3">
            @foreach ($pendingInvitations as $invitation)
                <x-ps.card padding="p-5" class="flex items-center justify-between gap-4 flex-wrap" wire:key="invitation-{{ $invitation->id }}">
                    <p class="text-sm text-gray-800">
                        <span class="font-semibold">{{ $invitation->inviter->name ?? 'Someone' }}</span>
                        invited you to join
                        <span class="font-semibold text-red-600">{{ $invitation->team->name }}</span>
                        <span class="block text-xs text-gray-400 mt-1 font-normal">{{ $invitation->created_at->diffForHumans() }}</span>
                    </p>
                    <div class="flex gap-2 shrink-0">
                        <x-ps.button wire:click="acceptInvitation({{ $invitation->id }})">
                            Accept
                        </x-ps.button>
                        <x-ps.button variant="secondary"
                            wire:click="declineInvitation({{ $invitation->id }})"
                            wire:confirm="Decline the invite to join {{ $invitation->team->name }}?">
                            Decline
                        </x-ps.button>
                    </div>
                </x-ps.card>
            @endforeach
        </div>
    @endif

    {{-- Stats grid --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-ps.stat-card label="Total Generations" :value="$stats['total_generations']">
            <x-slot:icon>
                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z" />
                </svg>
            </x-slot:icon>
        </x-ps.stat-card>

        <x-ps.stat-card label="Saved Posts" :value="$stats['saved_posts']">
            <x-slot:icon>
                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.593 3.322c1.1.128 1.907 1.077 1.907 2.185V21L12 17.25 4.5 21V5.507c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0111.186 0z" />
                </svg>
            </x-slot:icon>
        </x-ps.stat-card>

        <x-ps.stat-card label="Credits Remaining" :value="$stats['credits']" :valueClass="$stats['credits'] > 3 ? 'text-gray-900' : 'text-red-600'">
            <x-slot:icon>
                <svg class="size-5" fill="currentColor" viewBox="0 0 24 24"><path d="M13.5 2.25L3.75 13.5h6.75l-1.5 8.25 9.75-11.25h-6.75l1.5-8.25z"/></svg>
            </x-slot:icon>
        </x-ps.stat-card>

        <x-ps.stat-card label="Generated This Week" :value="$stats['this_week']">
            <x-slot:icon>
                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                </svg>
            </x-slot:icon>
        </x-ps.stat-card>
    </div>

    {{-- Quick actions --}}
    <x-ps.card>
        <h3 class="text-sm font-semibold text-gray-800 mb-3">Quick Actions</h3>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('generator') }}" wire:navigate
               class="inline-flex items-center gap-2 text-sm font-medium px-4 py-2 rounded-lg bg-gradient-to-r from-red-600 to-pink-600 text-white shadow-sm hover:from-red-700 hover:to-pink-700 transition">
                ✨ Generate a Post
            </a>
            <a href="{{ route('saved') }}" wire:navigate
               class="inline-flex items-center gap-2 text-sm font-medium px-4 py-2 rounded-lg border border-gray-200 text-gray-700 hover:bg-gray-50 transition">
                🤍 View Saved Posts
            </a>
            <a href="{{ route('history') }}" wire:navigate
               class="inline-flex items-center gap-2 text-sm font-medium px-4 py-2 rounded-lg border border-gray-200 text-gray-700 hover:bg-gray-50 transition">
                🕘 Browse History
            </a>
            <a href="{{ route('teams.index') }}" wire:navigate
               class="inline-flex items-center gap-2 text-sm font-medium px-4 py-2 rounded-lg border border-gray-200 text-gray-700 hover:bg-gray-50 transition">
                👥 Manage Teams
            </a>
        </div>
    </x-ps.card>

    {{-- CTA banner --}}
    <x-ps.gradient-banner class="flex items-center justify-between gap-4 flex-wrap">
        <div>
            <h3 class="font-bold text-lg">Ready to create something new?</h3>
            <p class="text-white/80 text-sm">Generate fresh social media posts in seconds.</p>
        </div>
        <a href="{{ route('generator') }}" wire:navigate
            class="bg-white text-red-600 px-5 py-2.5 rounded-lg font-semibold hover:bg-white/90 transition whitespace-nowrap">
            ✨ Generate Now
        </a>
    </x-ps.gradient-banner>

    {{-- Recent activity --}}
    <div>
        <div class="flex items-center justify-between mb-3">
            <h3 class="font-semibold text-gray-800">Recent Activity</h3>
            @if ($recentGenerations->count())
                <a href="{{ route('history') }}" wire:navigate class="text-sm font-medium text-red-600 hover:text-red-700">View all</a>
            @endif
        </div>

        @if ($recentGenerations->count())
            <x-ps.card padding="p-0">
                <div class="divide-y divide-gray-100">
                    @foreach ($recentGenerations as $gen)
                        <div class="p-4 flex items-center gap-3" wire:key="recent-gen-{{ $gen->id }}">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-red-50 text-red-500">
                                <x-platform-icon :platform="$gen->platform" class="size-4" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-gray-800 text-sm font-medium truncate">{{ \Illuminate\Support\Str::limit($gen->topic, 60) }}</p>
                                <p class="text-xs text-gray-400 mt-0.5">
                                    {{ ucfirst($gen->tone) }} · {{ ucfirst($gen->platform) }} · {{ $gen->created_at->diffForHumans() }}
                                </p>
                            </div>
                            <x-ps.badge :status="$gen->status" />
                        </div>
                    @endforeach
                </div>
            </x-ps.card>
        @else
            <x-ps.card class="text-center text-gray-500">
                No activity yet. <a href="{{ route('generator') }}" class="text-red-600 font-medium hover:underline" wire:navigate>Create your first post →</a>
            </x-ps.card>
        @endif
    </div>
</div>

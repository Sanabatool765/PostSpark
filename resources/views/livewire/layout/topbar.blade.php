<?php

use App\Livewire\Actions\Logout;
use Livewire\Attributes\Computed;
use Livewire\Volt\Component;

new class extends Component
{
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }

    public function switchContext(?int $teamId): void
    {
        $user = auth()->user();

        if ($teamId !== null && ! $user->teams->contains('id', $teamId)) {
            return;
        }

        $user->update(['current_team_id' => $teamId]);
    }

    #[Computed]
    public function notifications()
    {
        return auth()->user()->notifications()->latest()->limit(10)->get();
    }

    #[Computed]
    public function unreadCount()
    {
        return auth()->user()->unreadNotifications()->count();
    }

    public function markAsRead(string $notificationId): void
    {
        $notification = auth()->user()->notifications()->find($notificationId);

        if (! $notification) {
            return;
        }

        $notification->markAsRead();

        if ($url = $notification->data['url'] ?? null) {
            $this->redirect($url, navigate: true);
        }

        unset($this->notifications, $this->unreadCount);
    }

    public function markAllAsRead(): void
    {
        auth()->user()->unreadNotifications->markAsRead();

        unset($this->notifications, $this->unreadCount);
    }
}; ?>

<header class="sticky top-0 z-30 bg-white border-b border-gray-100">
    <div class="flex items-center gap-3 px-4 lg:px-8 h-16">
        <button @click="sidebarOpen = true" class="lg:hidden p-2 -ml-2 text-gray-500">
            <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5" />
            </svg>
        </button>

        <div class="hidden sm:block flex-1 max-w-md">
            <div class="relative">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 size-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <input type="text" placeholder="Search anything..."
                       class="w-full pl-9 pr-12 py-2 text-sm rounded-xl border border-gray-200 bg-gray-50 text-gray-700 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-red-500">
                <span class="hidden md:inline-flex absolute right-3 top-1/2 -translate-y-1/2 text-[10px] font-semibold text-gray-400 bg-white border border-gray-200 rounded px-1.5 py-0.5">⌘K</span>
            </div>
        </div>

        <div class="flex-1 sm:hidden"></div>

        <div class="flex items-center gap-1.5 ml-auto">
            {{-- Personal / Team context switcher --}}
            <div class="relative hidden sm:block" x-data="{ ctxOpen: false }">
                <button @click="ctxOpen = !ctxOpen" @click.outside="ctxOpen = false"
                        class="inline-flex items-center gap-1 px-3 py-2 border border-gray-200 text-sm font-medium rounded-xl text-gray-600 bg-white hover:bg-gray-50 transition">
                    <span>{{ auth()->user()->currentTeam?->name ?? 'Personal' }}</span>
                    <svg class="size-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                    </svg>
                </button>

                <div x-show="ctxOpen" x-cloak x-transition.opacity
                     class="absolute right-0 mt-2 w-56 bg-white rounded-xl shadow-lg ring-1 ring-gray-100 py-1.5 text-sm z-50">
                    <button wire:click="switchContext(null)" @click="ctxOpen = false" class="w-full text-left px-4 py-2 text-gray-700 hover:bg-gray-50">
                        {{ auth()->user()->current_team_id === null ? '✓ ' : '' }}Personal
                    </button>

                    @foreach (auth()->user()->teams as $team)
                        <button wire:click="switchContext({{ $team->id }})" @click="ctxOpen = false" class="w-full text-left px-4 py-2 text-gray-700 hover:bg-gray-50">
                            {{ auth()->user()->current_team_id === $team->id ? '✓ ' : '' }}{{ $team->name }}
                        </button>
                    @endforeach

                    <div class="border-t border-gray-100 mt-1 pt-1">
                        <a href="{{ route('teams.index') }}" wire:navigate class="block px-4 py-2 text-gray-500 hover:bg-gray-50">Manage Teams</a>
                    </div>
                </div>
            </div>

            {{-- Notifications --}}
            <div class="relative" x-data="{ notifOpen: false }">
                <button @click="notifOpen = !notifOpen" @click.outside="notifOpen = false"
                        class="relative p-2 rounded-xl text-gray-500 hover:bg-gray-100 transition">
                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                    </svg>
                    @if ($this->unreadCount > 0)
                        <span class="absolute top-1.5 right-1.5 size-2 rounded-full bg-red-500"></span>
                    @endif
                </button>

                <div x-show="notifOpen" x-cloak x-transition.opacity
                     class="absolute right-0 mt-2 w-80 bg-white rounded-xl shadow-lg ring-1 ring-gray-100 text-sm z-50 max-h-[26rem] overflow-y-auto">
                    <div class="flex items-center justify-between px-4 py-3 border-b border-gray-100 sticky top-0 bg-white">
                        <span class="font-semibold text-gray-800">Notifications</span>
                        @if ($this->unreadCount > 1)
                            <button wire:click="markAllAsRead" class="text-xs font-medium text-red-600 hover:text-red-700">
                                Mark all as read
                            </button>
                        @endif
                    </div>

                    @if ($this->notifications->isEmpty())
                        <p class="text-gray-500 p-4">You're all caught up — no new notifications.</p>
                    @else
                        <div class="divide-y divide-gray-100">
                            @foreach ($this->notifications as $notification)
                                @php
                                    $isUnread = is_null($notification->read_at);
                                    $iconType = $notification->data['icon'] ?? 'role';
                                    $iconStyles = [
                                        'team' => 'bg-blue-50 text-blue-600',
                                        'role' => 'bg-amber-50 text-amber-600',
                                        'credits' => 'bg-red-50 text-red-600',
                                    ];
                                @endphp
                                <button wire:click="markAsRead('{{ $notification->id }}')" wire:key="notif-{{ $notification->id }}"
                                        @click="notifOpen = false"
                                        class="w-full flex items-start gap-3 px-4 py-3 text-left hover:bg-gray-50 transition {{ $isUnread ? 'bg-red-50/30' : '' }}">
                                    <span class="flex size-8 shrink-0 items-center justify-center rounded-full {{ $iconStyles[$iconType] ?? $iconStyles['role'] }}">
                                        @if ($iconType === 'team')
                                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                                            </svg>
                                        @elseif ($iconType === 'credits')
                                            <svg class="size-4" fill="currentColor" viewBox="0 0 24 24">
                                                <path d="M13.5 2.25L3.75 13.5h6.75l-1.5 8.25 9.75-11.25h-6.75l1.5-8.25z"/>
                                            </svg>
                                        @else
                                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.75c0 5.592 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.75h-.152c-3.196 0-6.1-1.248-8.25-3.286z" />
                                            </svg>
                                        @endif
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block {{ $isUnread ? 'font-semibold text-gray-900' : 'font-medium text-gray-500' }}">
                                            {{ $notification->data['title'] ?? 'Notification' }}
                                        </span>
                                        <span class="block text-xs text-gray-500 mt-0.5">{{ $notification->data['message'] ?? '' }}</span>
                                        <span class="block text-[11px] text-gray-400 mt-1">{{ $notification->created_at->diffForHumans() }}</span>
                                    </span>
                                    @if ($isUnread)
                                        <span class="size-2 rounded-full bg-red-500 mt-1.5 shrink-0"></span>
                                    @endif
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            {{-- User menu --}}
            <div class="relative" x-data="{ userOpen: false }">
                <button @click="userOpen = !userOpen" @click.outside="userOpen = false"
                        class="flex items-center gap-2 pl-2 pr-1.5 py-1 rounded-xl hover:bg-gray-100 transition">
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-red-500 to-pink-600 text-white text-xs font-semibold">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </span>
                    <span class="hidden sm:block text-sm font-medium text-gray-700">{{ auth()->user()->name }}</span>
                    <svg class="size-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                    </svg>
                </button>

                <div x-show="userOpen" x-cloak x-transition.opacity
                     class="absolute right-0 mt-2 w-48 bg-white rounded-xl shadow-lg ring-1 ring-gray-100 py-1.5 text-sm z-50">
                    <a href="{{ route('profile') }}" wire:navigate class="block px-4 py-2 text-gray-700 hover:bg-gray-50">Profile</a>
                    @if (auth()->user()->is_admin)
                        <a href="{{ route('admin.dashboard') }}" wire:navigate class="block px-4 py-2 text-gray-700 hover:bg-gray-50">Admin Panel</a>
                    @endif
                    <button wire:click="logout" class="w-full text-left px-4 py-2 text-red-600 hover:bg-red-50">Log out</button>
                </div>
            </div>
        </div>
    </div>
</header>

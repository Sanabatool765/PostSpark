<?php

use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;

new class extends Component
{
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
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
                       class="w-full pl-9 pr-4 py-2 text-sm rounded-xl border border-gray-200 bg-gray-50 text-gray-700 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-red-500">
            </div>
        </div>

        <div class="flex-1 sm:hidden"></div>

        <div class="flex items-center gap-1.5 ml-auto">
            {{-- Notifications --}}
            <div class="relative" x-data="{ notifOpen: false }">
                <button @click="notifOpen = !notifOpen" @click.outside="notifOpen = false"
                        class="p-2 rounded-xl text-gray-500 hover:bg-gray-100 transition">
                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                    </svg>
                </button>
                <div x-show="notifOpen" x-cloak x-transition.opacity
                     class="absolute right-0 mt-2 w-64 bg-white rounded-xl shadow-lg ring-1 ring-gray-100 p-4 text-sm text-gray-500 z-50">
                    You're all caught up — no new notifications.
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
                    <a href="{{ url('/dashboard') }}" wire:navigate class="block px-4 py-2 text-gray-700 hover:bg-gray-50">Back to App</a>
                    <a href="{{ route('profile') }}" wire:navigate class="block px-4 py-2 text-gray-700 hover:bg-gray-50">Profile</a>
                    <button wire:click="logout" class="w-full text-left px-4 py-2 text-red-600 hover:bg-red-50">Log out</button>
                </div>
            </div>
        </div>
    </div>
</header>

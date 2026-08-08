<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'PostSpark') }}{{ isset($title) ? ' — '.$title : '' }}</title>

        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-[#F9FAFB]" x-data="{ sidebarOpen: false }">
        <div class="min-h-screen flex">
            {{-- Desktop sidebar --}}
            <aside class="hidden lg:flex lg:flex-col lg:w-64 lg:shrink-0 lg:sticky lg:top-0 lg:h-screen">
                @include('livewire.layout.dashboard-sidebar')
            </aside>

            {{-- Mobile sidebar drawer --}}
            <div x-show="sidebarOpen" x-cloak class="fixed inset-0 z-40 lg:hidden" @keydown.escape.window="sidebarOpen = false">
                <div x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false" class="fixed inset-0 bg-gray-900/50"></div>

                <aside x-show="sidebarOpen"
                       x-transition:enter="transition ease-out duration-200"
                       x-transition:enter-start="-translate-x-full"
                       x-transition:enter-end="translate-x-0"
                       x-transition:leave="transition ease-in duration-150"
                       x-transition:leave-start="translate-x-0"
                       x-transition:leave-end="-translate-x-full"
                       @click.outside="sidebarOpen = false"
                       class="relative flex flex-col w-72 h-full">
                    @include('livewire.layout.dashboard-sidebar')
                </aside>
            </div>

            {{-- Main content --}}
            <div class="flex-1 min-w-0 flex flex-col">
                <livewire:layout.topbar />

                <main class="flex-1 p-4 sm:p-6 lg:p-8">
                    @if (session('status'))
                        <div class="mb-6 p-3 bg-amber-50 border border-amber-200 rounded-xl">
                            <p class="text-amber-700 text-sm">{{ session('status') }}</p>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="mb-6 p-3 bg-red-50 border border-red-200 rounded-xl">
                            <p class="text-red-600 text-sm">{{ session('error') }}</p>
                        </div>
                    @endif

                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>

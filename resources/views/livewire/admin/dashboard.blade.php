<div class="space-y-6">
    <x-ps.page-header icon="👋" :title="'Good '.$greeting.', '.$adminFirstName" subtitle="Here's what's happening with your platform today.">
        <x-slot:actions>
            <span class="text-sm font-medium text-gray-500">{{ $today }}</span>
        </x-slot:actions>
    </x-ps.page-header>

    {{-- Stats grid --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        @php
            $statCards = [
                ['label' => 'Total Users', 'value' => $stats['total_users'], 'trend' => $trends['total_users'], 'path' => 'M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z'],
                ['label' => 'Total Generations', 'value' => $stats['total_generations'], 'trend' => $trends['total_generations'], 'path' => 'M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z'],
                ['label' => 'Saved Posts', 'value' => $stats['total_saved_posts'], 'trend' => $trends['total_saved_posts'], 'path' => 'M17.593 3.322c1.1.128 1.907 1.077 1.907 2.185V21L12 17.25 4.5 21V5.507c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0111.186 0z'],
                ['label' => 'Credits Held (All Users)', 'value' => number_format($stats['total_credits']), 'trend' => null, 'path' => 'M13.5 2.25L3.75 13.5h6.75l-1.5 8.25 9.75-11.25h-6.75l1.5-8.25z'],
            ];
        @endphp

        @foreach ($statCards as $card)
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 flex items-start gap-4">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-red-50 text-red-600">
                    <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $card['path'] }}" />
                    </svg>
                </span>
                <div>
                    <p class="text-xs font-medium text-gray-500">{{ $card['label'] }}</p>
                    <p class="text-2xl font-bold text-gray-900 mt-1">{{ $card['value'] }}</p>
                    @if ($card['trend'])
                        <p class="mt-1.5 text-xs font-semibold {{ $card['trend']['direction'] === 'up' ? 'text-emerald-600' : ($card['trend']['direction'] === 'down' ? 'text-red-500' : 'text-gray-400') }}">
                            {{ $card['trend']['direction'] === 'up' ? '↑' : ($card['trend']['direction'] === 'down' ? '↓' : '—') }}
                            {{ $card['trend']['percent'] }}% this week
                        </p>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    {{-- Generations chart + Credits usage donut --}}
    <div class="grid lg:grid-cols-3 gap-4">
        <x-ps.card class="lg:col-span-2">
            <div class="flex items-center justify-between mb-6">
                <h2 class="font-semibold text-gray-800">Generations Overview</h2>
                <span class="text-xs font-medium text-gray-500 bg-gray-50 px-3 py-1.5 rounded-lg">Last 7 Days</span>
            </div>

            @php
                $chartWidth = 700;
                $chartHeight = 180;
                $chartMax = max(1, $dailyGenerations->max('count'));
                $chartCount = $dailyGenerations->count();
                $stepX = $chartCount > 1 ? $chartWidth / ($chartCount - 1) : 0;

                $coords = $dailyGenerations->values()->map(function ($day, $i) use ($stepX, $chartHeight, $chartMax) {
                    return [
                        'x' => round($i * $stepX, 1),
                        'y' => round($chartHeight - 10 - (($day['count'] / $chartMax) * ($chartHeight - 20)), 1),
                        'count' => $day['count'],
                        'label' => $day['label'],
                    ];
                });

                $linePath = $coords->map(fn ($c, $i) => ($i === 0 ? 'M' : 'L')."{$c['x']},{$c['y']}")->implode(' ');
                $areaPath = $linePath." L{$chartWidth},{$chartHeight} L0,{$chartHeight} Z";
            @endphp

            <svg viewBox="0 0 {{ $chartWidth }} {{ $chartHeight }}" preserveAspectRatio="none" class="w-full h-40">
                <defs>
                    <linearGradient id="genAreaGradient" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#dc2626" stop-opacity="0.25" />
                        <stop offset="100%" stop-color="#ec4899" stop-opacity="0" />
                    </linearGradient>
                    <linearGradient id="genLineGradient" x1="0" y1="0" x2="1" y2="0">
                        <stop offset="0%" stop-color="#dc2626" />
                        <stop offset="100%" stop-color="#db2777" />
                    </linearGradient>
                </defs>

                <line x1="0" y1="10" x2="{{ $chartWidth }}" y2="10" class="stroke-gray-100" stroke-width="1" />
                <line x1="0" y1="90" x2="{{ $chartWidth }}" y2="90" class="stroke-gray-100" stroke-width="1" />
                <line x1="0" y1="170" x2="{{ $chartWidth }}" y2="170" class="stroke-gray-200" stroke-width="1" />

                <path d="{{ $areaPath }}" fill="url(#genAreaGradient)" />
                <path d="{{ $linePath }}" fill="none" stroke="url(#genLineGradient)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />

                @foreach ($coords as $c)
                    <circle cx="{{ $c['x'] }}" cy="{{ $c['y'] }}" r="4" class="fill-red-600 stroke-white" stroke-width="2" />
                @endforeach
            </svg>

            <div class="flex justify-between mt-2">
                @foreach ($coords as $c)
                    <span class="text-xs text-gray-400">{{ $c['label'] }}</span>
                @endforeach
            </div>
        </x-ps.card>

        <x-ps.card class="flex flex-col">
            <h2 class="font-semibold text-gray-800 mb-6">Credits Usage</h2>

            <div class="flex-1 flex flex-col items-center justify-center">
                <div class="relative size-32"
                     style="background: conic-gradient(#dc2626 {{ $creditsUsedPercent }}%, #e5e7eb {{ $creditsUsedPercent }}% 100%); border-radius: 9999px;">
                    <div class="absolute inset-2.5 bg-white rounded-full flex flex-col items-center justify-center">
                        <span class="text-xl font-bold text-gray-900">{{ $creditsUsedPercent }}%</span>
                        <span class="text-[10px] text-gray-400">Used</span>
                    </div>
                </div>
            </div>

            <div class="mt-6 w-full space-y-2 text-sm">
                <div class="flex items-center justify-between">
                    <span class="flex items-center gap-2 text-gray-500">
                        <span class="size-2.5 rounded-full bg-red-600"></span>
                        Used
                    </span>
                    <span class="font-semibold text-gray-800">{{ number_format($creditsUsed) }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="flex items-center gap-2 text-gray-500">
                        <span class="size-2.5 rounded-full bg-gray-200"></span>
                        Remaining
                    </span>
                    <span class="font-semibold text-gray-800">{{ number_format($creditsRemaining) }}</span>
                </div>
                <div class="flex items-center justify-between pt-2 mt-2 border-t border-gray-100">
                    <span class="text-gray-500">Total Credits</span>
                    <span class="font-semibold text-gray-800">{{ number_format($creditsUsed + $creditsRemaining) }}</span>
                </div>
            </div>
        </x-ps.card>
    </div>

    {{-- Recent activity + recent users + quick actions --}}
    <div class="grid lg:grid-cols-3 gap-4">
        <x-ps.card>
            <h2 class="font-semibold text-gray-800 mb-5">Recent Activity</h2>

            @if ($activity->isEmpty())
                <p class="text-sm text-gray-400 text-center py-6">No activity yet.</p>
            @else
                <div class="space-y-4">
                    @foreach ($activity as $event)
                        <div class="flex items-start gap-3">
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-red-50 text-red-500">
                                @if ($event['type'] === 'user')
                                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z" />
                                    </svg>
                                @elseif ($event['type'] === 'generation')
                                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                                    </svg>
                                @else
                                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.593 3.322c1.1.128 1.907 1.077 1.907 2.185V21L12 17.25 4.5 21V5.507c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0111.186 0z" />
                                    </svg>
                                @endif
                            </span>

                            <div class="min-w-0 flex-1">
                                <p class="text-sm text-gray-700 truncate">{{ $event['text'] }}</p>
                                <p class="text-xs text-gray-400 mt-0.5">{{ $event['time']->diffForHumans() }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ps.card>

        <x-ps.card>
            <div class="flex items-center justify-between mb-5">
                <h2 class="font-semibold text-gray-800">Recent Users</h2>
                <a href="{{ route('admin.users') }}" wire:navigate class="text-xs font-semibold text-red-600 hover:text-red-700">View all →</a>
            </div>

            @if ($recentUsersTable->isEmpty())
                <p class="text-sm text-gray-400 text-center py-6">No users yet.</p>
            @else
                <div class="space-y-4">
                    @foreach ($recentUsersTable as $user)
                        <div class="flex items-center gap-3">
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-red-500 to-pink-600 text-white text-xs font-semibold">
                                {{ strtoupper(substr($user->name, 0, 1)) }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium text-gray-800 truncate">{{ $user->name }}</p>
                                <p class="text-xs text-gray-400 truncate">{{ $user->email }}</p>
                            </div>
                            <div class="text-right shrink-0">
                                <p class="text-xs font-semibold text-red-600">⚡ {{ $user->credits }}</p>
                                <p class="text-[11px] text-gray-400 mt-0.5">{{ $user->created_at->diffForHumans() }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ps.card>

        <x-ps.card>
            <h2 class="font-semibold text-gray-800 mb-5">Quick Actions</h2>

            <div class="space-y-3">
                <a href="{{ route('generator') }}" wire:navigate
                   class="flex items-center gap-3 rounded-lg px-4 py-3 text-sm font-semibold text-white bg-gradient-to-r from-red-600 to-pink-600 hover:from-red-700 hover:to-pink-700 transition shadow-sm shadow-red-600/20">
                    <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                    </svg>
                    Create New Post
                </a>

                <a href="{{ route('admin.users') }}" wire:navigate
                   class="flex items-center gap-3 rounded-lg px-4 py-3 text-sm font-semibold text-red-600 bg-red-50 hover:bg-red-100 transition">
                    <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                    </svg>
                    Manage Users
                </a>

                <a href="{{ route('admin.templates') }}" wire:navigate
                   class="flex items-center gap-3 rounded-lg px-4 py-3 text-sm font-semibold text-gray-700 bg-gray-50 hover:bg-gray-100 transition">
                    <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.014 8.25 4.977 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25z" />
                    </svg>
                    Manage Templates
                </a>
            </div>
        </x-ps.card>
    </div>
</div>

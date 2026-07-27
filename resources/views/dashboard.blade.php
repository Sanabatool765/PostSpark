<div class="max-w-4xl mx-auto p-6">
    <h2 class="text-xl font-bold mb-6">👋 Welcome back, {{ auth()->user()->name }}</h2>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
        <div class="bg-white rounded-lg shadow p-5">
            <p class="text-xs text-gray-400 mb-1">Total Generations</p>
            <p class="text-3xl font-bold text-indigo-600">{{ $stats['total_generations'] }}</p>
        </div>
        <div class="bg-white rounded-lg shadow p-5">
            <p class="text-xs text-gray-400 mb-1">Saved Posts</p>
            <p class="text-3xl font-bold text-indigo-600">{{ $stats['saved_posts'] }}</p>
        </div>
        <div class="bg-white rounded-lg shadow p-5">
            <p class="text-xs text-gray-400 mb-1">Credits Remaining</p>
            <p class="text-3xl font-bold {{ $stats['credits'] > 3 ? 'text-indigo-600' : 'text-red-500' }}">
                ⚡ {{ $stats['credits'] }}
            </p>
        </div>
    </div>

    <div class="bg-indigo-600 rounded-lg shadow p-6 mb-8 text-white flex justify-between items-center">
        <div>
            <h3 class="font-bold text-lg">Ready to create something new?</h3>
            <p class="text-indigo-100 text-sm">Generate fresh social media posts in seconds.</p>
        </div>
        <a href="{{ route('generator') }}" wire:navigate
            class="bg-white text-indigo-600 px-5 py-2 rounded-md font-semibold hover:bg-indigo-50 whitespace-nowrap">
            ✨ Generate Now
        </a>
    </div>

    <div>
        <h3 class="font-semibold text-gray-700 mb-3">Recent Activity</h3>

        @if ($recentGenerations->count())
            <div class="bg-white rounded-lg shadow divide-y">
                @foreach ($recentGenerations as $gen)
                    <div class="p-4 flex justify-between items-center">
                        <div>
                            <p class="text-gray-800 text-sm font-medium">{{ \Illuminate\Support\Str::limit($gen->topic, 50) }}</p>
                            <p class="text-xs text-gray-400 mt-1">
                                {{ ucfirst($gen->tone) }} · {{ ucfirst($gen->platform) }} · {{ $gen->created_at->diffForHumans() }}
                            </p>
                        </div>
                    </div>
                @endforeach
            </div>
            <a href="{{ route('history') }}" wire:navigate class="text-indigo-600 text-sm hover:underline mt-2 inline-block">
                View full history →
            </a>
        @else
            <div class="bg-white rounded-lg shadow p-8 text-center text-gray-500">
                No activity yet. <a href="{{ route('generator') }}" class="text-indigo-600 hover:underline" wire:navigate>Create your first post →</a>
            </div>
        @endif
    </div>
</div>
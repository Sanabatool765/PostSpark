<div class="p-6 lg:p-8 max-w-6xl mx-auto w-full">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-50">Generations</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Read-only view of every generation across all users.</p>
    </div>

    <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm ring-1 ring-gray-100 dark:ring-gray-800 overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-100 dark:divide-gray-800 text-sm">
            <thead class="bg-gray-50 dark:bg-gray-800/60">
                <tr class="text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">
                    <th class="px-4 py-3">User</th>
                    <th class="px-4 py-3">Topic</th>
                    <th class="px-4 py-3">Tone</th>
                    <th class="px-4 py-3">Platform</th>
                    <th class="px-4 py-3">Created</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($generations as $gen)
                    <tr wire:key="gen-{{ $gen->id }}">
                        <td class="px-4 py-3">
                            <p class="font-medium text-gray-800 dark:text-gray-100">{{ $gen->user->name ?? 'Deleted user' }}</p>
                            <p class="text-xs text-gray-400 dark:text-gray-500">{{ $gen->user->email ?? '' }}</p>
                        </td>
                        <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ \Illuminate\Support\Str::limit($gen->topic, 60) }}</td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ ucfirst($gen->tone) }}</td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ ucfirst($gen->platform) }}</td>
                        <td class="px-4 py-3 text-gray-400 dark:text-gray-500 text-xs">{{ $gen->created_at->format('M j, Y H:i') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-gray-400 dark:text-gray-500">No generations yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $generations->links() }}
    </div>
</div>

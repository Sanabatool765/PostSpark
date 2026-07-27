<div class="space-y-6">
    <x-ps.page-header icon="👥" title="Users" subtitle="Manage accounts, credits, and admin access." />

    @if ($successMessage)
        <div class="p-3 bg-green-50 border border-green-200 rounded-xl text-green-700 text-sm">{{ $successMessage }}</div>
    @endif
    @if ($errorMessage)
        <div class="p-3 bg-red-50 border border-red-200 rounded-xl text-red-600 text-sm">{{ $errorMessage }}</div>
    @endif

    <input type="text" wire:model.live.debounce.400ms="search" placeholder="Search by name or email..."
           class="w-full max-w-sm rounded-lg border-gray-200 shadow-sm text-sm focus:border-red-500 focus:ring-red-500">

    {{-- Desktop table --}}
    <x-ps.card padding="p-0" class="hidden md:block overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-100 text-sm">
            <thead class="bg-gray-50">
                <tr class="text-left text-xs font-semibold text-gray-500 uppercase tracking-wide">
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Email</th>
                    <th class="px-4 py-3">Credits</th>
                    <th class="px-4 py-3">Role</th>
                    <th class="px-4 py-3">Joined</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($users as $user)
                    <tr wire:key="user-{{ $user->id }}">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-red-500 to-pink-600 text-white text-xs font-semibold">
                                    {{ strtoupper(substr($user->name, 0, 1)) }}
                                </span>
                                <span class="font-medium text-gray-800">{{ $user->name }}</span>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-gray-500">{{ $user->email }}</td>
                        <td class="px-4 py-3">
                            @if ($adjustingUserId === $user->id)
                                <div class="flex items-center gap-2">
                                    <input type="number" wire:model="creditAmount" placeholder="±amount"
                                           class="w-24 rounded-lg border-gray-200 shadow-sm text-sm focus:border-red-500 focus:ring-red-500">
                                    <button wire:click="applyAdjust" class="text-xs px-2 py-1 bg-gradient-to-r from-red-600 to-pink-600 text-white rounded-lg hover:from-red-700 hover:to-pink-700">Save</button>
                                    <button wire:click="cancelAdjust" class="text-xs px-2 py-1 border border-gray-200 rounded-lg hover:bg-gray-50">Cancel</button>
                                </div>
                                @error('creditAmount') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                            @else
                                <span class="font-semibold {{ $user->credits > 3 ? 'text-gray-800' : 'text-red-500' }}">⚡ {{ $user->credits }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-1 rounded-full {{ $user->is_admin ? 'bg-red-50 text-red-600' : 'bg-gray-100 text-gray-500' }}">
                                <span class="size-1.5 rounded-full {{ $user->is_admin ? 'bg-red-600' : 'bg-gray-400' }}"></span>
                                {{ $user->is_admin ? 'Admin' : 'User' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-gray-400 text-xs">{{ $user->created_at->format('M j, Y') }}</td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-2 flex-wrap">
                                @if ($adjustingUserId !== $user->id)
                                    <button wire:click="startAdjust({{ $user->id }})" class="text-xs px-2 py-1 border border-gray-200 rounded-lg hover:bg-gray-50 whitespace-nowrap">
                                        Adjust Credits
                                    </button>
                                @endif

                                <button wire:click="toggleAdmin({{ $user->id }})"
                                        @if ($user->id === auth()->id() && $user->is_admin) disabled @endif
                                        wire:confirm="{{ $user->is_admin ? 'Remove admin access for '.$user->name.'?' : 'Grant admin access to '.$user->name.'?' }}"
                                        class="text-xs px-2 py-1 border border-gray-200 rounded-lg hover:bg-gray-50 disabled:opacity-40 disabled:cursor-not-allowed whitespace-nowrap">
                                    {{ $user->is_admin ? 'Demote' : 'Promote' }}
                                </button>

                                @if ($user->id !== auth()->id())
                                    <button wire:click="confirmRemove({{ $user->id }})"
                                            class="text-xs px-2 py-1 border border-red-200 text-red-600 rounded-lg hover:bg-red-50 whitespace-nowrap">
                                        Remove
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-gray-400">No users found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </x-ps.card>

    {{-- Mobile stacked cards --}}
    <div class="md:hidden space-y-3">
        @forelse ($users as $user)
            <x-ps.card wire:key="user-mobile-{{ $user->id }}">
                <div class="flex items-center gap-3 mb-3">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-red-500 to-pink-600 text-white text-xs font-semibold">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="font-medium text-gray-800 truncate">{{ $user->name }}</p>
                        <p class="text-xs text-gray-400 truncate">{{ $user->email }}</p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-1 rounded-full shrink-0 {{ $user->is_admin ? 'bg-red-50 text-red-600' : 'bg-gray-100 text-gray-500' }}">
                        {{ $user->is_admin ? 'Admin' : 'User' }}
                    </span>
                </div>

                <div class="flex items-center justify-between text-xs text-gray-500 mb-3">
                    <span>Joined {{ $user->created_at->format('M j, Y') }}</span>

                    @if ($adjustingUserId === $user->id)
                        <div class="flex items-center gap-1.5">
                            <input type="number" wire:model="creditAmount" placeholder="±amount"
                                   class="w-20 rounded-lg border-gray-200 shadow-sm text-xs focus:border-red-500 focus:ring-red-500">
                            <button wire:click="applyAdjust" class="text-xs px-2 py-1 bg-gradient-to-r from-red-600 to-pink-600 text-white rounded-lg">Save</button>
                        </div>
                    @else
                        <span class="font-semibold {{ $user->credits > 3 ? 'text-gray-800' : 'text-red-500' }}">⚡ {{ $user->credits }} credits</span>
                    @endif
                </div>
                @error('creditAmount') <p class="text-red-500 text-xs mb-2">{{ $message }}</p> @enderror

                <div class="flex flex-wrap gap-2">
                    @if ($adjustingUserId === $user->id)
                        <button wire:click="cancelAdjust" class="text-xs px-2.5 py-1.5 border border-gray-200 rounded-lg">Cancel</button>
                    @else
                        <button wire:click="startAdjust({{ $user->id }})" class="text-xs px-2.5 py-1.5 border border-gray-200 rounded-lg">
                            Adjust Credits
                        </button>
                    @endif

                    <button wire:click="toggleAdmin({{ $user->id }})"
                            @if ($user->id === auth()->id() && $user->is_admin) disabled @endif
                            wire:confirm="{{ $user->is_admin ? 'Remove admin access for '.$user->name.'?' : 'Grant admin access to '.$user->name.'?' }}"
                            class="text-xs px-2.5 py-1.5 border border-gray-200 rounded-lg disabled:opacity-40 disabled:cursor-not-allowed">
                        {{ $user->is_admin ? 'Demote' : 'Promote' }}
                    </button>

                    @if ($user->id !== auth()->id())
                        <button wire:click="confirmRemove({{ $user->id }})"
                                class="text-xs px-2.5 py-1.5 border border-red-200 text-red-600 rounded-lg">
                            Remove
                        </button>
                    @endif
                </div>
            </x-ps.card>
        @empty
            <x-ps.card class="text-center text-gray-400">No users found.</x-ps.card>
        @endforelse
    </div>

    <div>
        {{ $users->links() }}
    </div>

    {{-- Remove confirmation modal --}}
    @if ($removingUserId)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-gray-900/50" wire:click="cancelRemove"></div>

            <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-sm p-6">
                <div class="flex items-center gap-3 mb-4">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-red-50 text-red-600">
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                        </svg>
                    </span>
                    <h3 class="font-semibold text-gray-900">Remove user</h3>
                </div>

                <p class="text-sm text-gray-600 mb-6">
                    Are you sure you want to remove <span class="font-semibold text-gray-800">{{ $removingUserName }}</span>?
                    This will permanently delete their account and cannot be undone.
                </p>

                <div class="flex gap-2">
                    <button wire:click="removeUser"
                            class="flex-1 inline-flex items-center justify-center rounded-lg text-sm font-semibold px-4 py-2.5 bg-red-600 text-white hover:bg-red-700 transition">
                        Yes, Remove
                    </button>
                    <button wire:click="cancelRemove"
                            class="flex-1 inline-flex items-center justify-center rounded-lg text-sm font-semibold px-4 py-2.5 border border-gray-200 text-gray-700 hover:bg-gray-50 transition">
                        Cancel
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>

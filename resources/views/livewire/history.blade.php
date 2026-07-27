<div class="space-y-6">
    <x-ps.page-header icon="📜" title="Generation History" subtitle="Browse, filter, and export your past AI-generated posts.">
        <x-slot:actions>
            @if ($generations->count())
                <x-dropdown align="right" width="56">
                    <x-slot name="trigger">
                        <x-ps.button variant="secondary" type="button">
                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 12m0 0l4.5-4.5M12 12V3" />
                            </svg>
                            Export
                            <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                            </svg>
                        </x-ps.button>
                    </x-slot>
                    <x-slot name="content">
                        <button type="button" wire:click="exportCsv" class="flex items-center gap-2.5 w-full px-4 py-2 text-start text-sm leading-5 text-gray-700 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 transition duration-150 ease-in-out">
                            <svg class="size-4 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 12m0 0l4.5-4.5M12 12V3" />
                            </svg>
                            Export as CSV
                        </button>
                        <button type="button" wire:click="exportDocx" class="flex items-center gap-2.5 w-full px-4 py-2 text-start text-sm leading-5 text-gray-700 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 transition duration-150 ease-in-out">
                            <svg class="size-4 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                            </svg>
                            Export as Word (.docx)
                        </button>
                    </x-slot>
                </x-dropdown>
            @endif
        </x-slot:actions>
    </x-ps.page-header>

    {{-- Filters --}}
    <x-ps.card>
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <p class="text-xs font-semibold text-gray-500 mb-2">Platform</p>
                <div class="flex flex-wrap gap-2">
                    <button wire:click="setPlatformFilter('all')"
                        class="text-sm font-medium px-3 py-1.5 rounded-lg border transition {{ $platformFilter === 'all' ? 'bg-gradient-to-r from-red-600 to-pink-600 text-white border-transparent' : 'bg-white border-gray-200 text-gray-700 hover:bg-gray-50' }}">
                        All
                    </button>
                    @foreach ($platformOptions as $p)
                        <button wire:click="setPlatformFilter('{{ $p }}')"
                            class="inline-flex items-center gap-1.5 text-sm font-medium px-3 py-1.5 rounded-lg border transition {{ $platformFilter === $p ? 'bg-gradient-to-r from-red-600 to-pink-600 text-white border-transparent' : 'bg-white border-gray-200 text-gray-700 hover:bg-gray-50' }}">
                            <x-platform-icon :platform="$p" class="size-4" />
                            {{ ucfirst($p) }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div>
                <p class="text-xs font-semibold text-gray-500 mb-2">Date</p>
                <div class="flex flex-wrap gap-2">
                    <button wire:click="setDateFilter('all')"
                        class="text-sm font-medium px-3 py-1.5 rounded-lg border transition {{ $dateFilter === 'all' ? 'bg-gradient-to-r from-red-600 to-pink-600 text-white border-transparent' : 'bg-white border-gray-200 text-gray-700 hover:bg-gray-50' }}">
                        All Time
                    </button>
                    <button wire:click="setDateFilter('7')"
                        class="text-sm font-medium px-3 py-1.5 rounded-lg border transition {{ $dateFilter === '7' ? 'bg-gradient-to-r from-red-600 to-pink-600 text-white border-transparent' : 'bg-white border-gray-200 text-gray-700 hover:bg-gray-50' }}">
                        Last 7 Days
                    </button>
                    <button wire:click="setDateFilter('30')"
                        class="text-sm font-medium px-3 py-1.5 rounded-lg border transition {{ $dateFilter === '30' ? 'bg-gradient-to-r from-red-600 to-pink-600 text-white border-transparent' : 'bg-white border-gray-200 text-gray-700 hover:bg-gray-50' }}">
                        Last 30 Days
                    </button>
                </div>
            </div>
        </div>
    </x-ps.card>

    @if ($generations->count())
        <div class="space-y-3">
            @foreach ($generations as $gen)
                <x-ps.card padding="p-0" wire:key="gen-{{ $gen->id }}">
                    <div class="w-full flex items-center gap-3 p-4">
                        <button wire:click="toggle({{ $gen->id }})" class="flex-1 flex items-center gap-3 text-left min-w-0">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-red-50 text-red-500">
                                <x-platform-icon :platform="$gen->platform" class="size-4" />
                            </span>
                            <div class="min-w-0">
                                <p class="font-medium text-gray-800 truncate">{{ \Illuminate\Support\Str::limit($gen->topic, 60) ?: ucfirst($gen->platform).' post' }}</p>
                                <p class="text-xs text-gray-400 mt-0.5">
                                    {{ ucfirst($gen->tone) }} · {{ ucfirst($gen->platform) }} · {{ $gen->created_at->diffForHumans() }}
                                </p>
                            </div>
                        </button>

                        <x-ps.badge :status="$gen->status" />

                        <button wire:click="deleteGeneration({{ $gen->id }})"
                            wire:confirm="Delete this generation and all its variations?"
                            class="p-2 rounded-lg text-gray-400 hover:text-red-600 hover:bg-red-50 transition">
                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                            </svg>
                        </button>

                        <button wire:click="toggle({{ $gen->id }})" class="text-gray-400 hover:text-gray-600 p-1">
                            <svg class="size-4 transition-transform {{ $openId === $gen->id ? 'rotate-180' : '' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                            </svg>
                        </button>
                    </div>

                    {{-- Variations (expandable) --}}
                    @if ($openId === $gen->id)
                        <div class="border-t border-gray-100 px-4 pb-4 space-y-3">
                            @if ($gen->status === 'failed')
                                <p class="text-sm text-red-500 pt-3">⚠️ This generation failed — no variations were produced.</p>
                            @endif

                            @foreach ($gen->variations as $i => $v)
                                <div class="pt-3" x-data="{ copied: false }">
                                    <div class="flex justify-between items-center mb-1">
                                        <span class="text-sm font-semibold text-red-600">Variation {{ $i + 1 }}</span>
                                        <span class="text-xs text-gray-400">{{ $v->character_count }} chars</span>
                                    </div>
                                    <p class="text-gray-800 whitespace-pre-line text-sm mb-1">{{ $v->post_text }}</p>
                                    <p class="text-red-500 text-sm mb-2">{{ $v->hashtags }}</p>
                                    <button
                                        x-on:click="navigator.clipboard.writeText(@js($v->post_text . "\n\n" . $v->hashtags)); copied = true; setTimeout(() => copied = false, 2000)"
                                        class="text-xs px-3 py-1 border border-gray-200 rounded-lg hover:bg-gray-50">
                                        <span x-show="!copied">📋 Copy</span>
                                        <span x-show="copied" class="text-green-600">✓ Copied!</span>
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-ps.card>
            @endforeach
        </div>

        <div>
            {{ $generations->links() }}
        </div>
    @else
        <x-ps.card class="text-center text-gray-500">
           No generations match these filters. <a href="{{ route('generator') }}" class="text-red-600 font-medium hover:underline" wire:navigate>Generate your first post →</a>
        </x-ps.card>
    @endif
</div>

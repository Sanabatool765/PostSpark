<div class="space-y-6">
    <x-ps.page-header icon="🗓️" title="Calendar" subtitle="Plan and track your scheduled posts.">
        <x-slot:actions>
            <x-ps.button wire:click="openScheduleModal">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Schedule New Post
            </x-ps.button>
        </x-slot:actions>
    </x-ps.page-header>

    <div class="p-3 bg-amber-50 border border-amber-200 rounded-xl">
        <p class="text-amber-700 text-sm">
            📌 This is a scheduling reminder, not live publishing — export or copy manually. Direct publishing to platforms is coming soon.
        </p>
    </div>

    {{-- Month navigation (shared by desktop grid + mobile agenda) --}}
    <x-ps.card>
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <button wire:click="previousMonth" class="p-2 rounded-lg border border-gray-200 hover:bg-gray-50 text-gray-600">
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                    </svg>
                </button>
                <h2 class="text-lg font-bold text-gray-900 w-40 text-center">{{ $monthLabel }}</h2>
                <button wire:click="nextMonth" class="p-2 rounded-lg border border-gray-200 hover:bg-gray-50 text-gray-600">
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                    </svg>
                </button>
            </div>
            <button wire:click="goToToday" class="text-sm font-medium px-3 py-1.5 rounded-lg border border-gray-200 hover:bg-gray-50 text-gray-700">
                Today
            </button>
        </div>

        {{-- Desktop month grid --}}
        <div class="hidden md:block mt-6">
            <div class="grid grid-cols-7 gap-2 mb-2">
                @foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $d)
                    <div class="text-center text-xs font-semibold text-gray-400 uppercase tracking-wide py-1">{{ $d }}</div>
                @endforeach
            </div>

            <div class="grid grid-cols-7 gap-2">
                @foreach ($weeks as $week)
                    @foreach ($week as $cell)
                        @if ($cell === null)
                            <div class="rounded-lg bg-gray-50/60 min-h-[104px]"></div>
                        @else
                            @php
                                $isToday = $cell['date'] === $today;
                                $isSelected = $cell['date'] === $selectedDate;
                                $visiblePosts = $cell['posts']->take(3);
                                $extra = $cell['posts']->count() - $visiblePosts->count();
                            @endphp
                            <button type="button" wire:click="selectDate('{{ $cell['date'] }}')" wire:key="cell-{{ $cell['date'] }}"
                                class="text-left rounded-lg border p-2 min-h-[104px] flex flex-col gap-1 transition {{ $isSelected ? 'border-red-400 bg-red-50/50 ring-2 ring-red-200' : ($isToday ? 'border-red-200 bg-red-50/20 hover:bg-red-50/40' : 'border-gray-100 bg-white hover:bg-gray-50') }}">
                                <span class="text-xs font-semibold {{ $isToday ? 'text-red-600' : 'text-gray-600' }}">{{ $cell['day'] }}</span>

                                @foreach ($visiblePosts as $post)
                                    <span class="inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 text-[10px] font-medium truncate {{ $platformChipClasses[$post->platform] ?? 'bg-gray-500 text-white' }}">
                                        <x-platform-icon :platform="$post->platform" class="size-2.5 shrink-0" />
                                        <span class="truncate">{{ \Illuminate\Support\Str::limit($post->post_text, 16) }}</span>
                                    </span>
                                @endforeach

                                @if ($extra > 0)
                                    <span class="text-[10px] text-gray-400 font-medium">+{{ $extra }} more</span>
                                @endif
                            </button>
                        @endif
                    @endforeach
                @endforeach
            </div>
        </div>

        {{-- Mobile agenda view --}}
        <div class="md:hidden mt-6 space-y-3">
            @forelse ($monthPostsByDate as $date => $posts)
                <button type="button" wire:click="selectDate('{{ $date }}')"
                    class="w-full text-left rounded-lg border p-3 transition {{ $selectedDate === $date ? 'border-red-400 bg-red-50/50 ring-2 ring-red-200' : ($date === $today ? 'border-red-200 bg-red-50/20' : 'border-gray-100 hover:bg-gray-50') }}">
                    <div class="flex items-center justify-between mb-1.5">
                        <span class="text-sm font-semibold {{ $date === $today ? 'text-red-600' : 'text-gray-800' }}">
                            {{ \Illuminate\Support\Carbon::parse($date)->format('D, M j') }}
                        </span>
                        <span class="text-xs text-gray-400">{{ $posts->count() }} post{{ $posts->count() === 1 ? '' : 's' }}</span>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($posts as $post)
                            <span class="inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 text-[10px] font-medium {{ $platformChipClasses[$post->platform] ?? 'bg-gray-500 text-white' }}">
                                <x-platform-icon :platform="$post->platform" class="size-2.5" />
                                {{ ucfirst($post->platform) }}
                            </span>
                        @endforeach
                    </div>
                </button>
            @empty
                <p class="text-sm text-gray-400 text-center py-6">No posts scheduled this month.</p>
            @endforelse
        </div>
    </x-ps.card>

    {{-- Day detail panel --}}
    @if ($selectedDate)
        <x-ps.card>
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-semibold text-gray-800">{{ \Illuminate\Support\Carbon::parse($selectedDate)->format('l, F j, Y') }}</h3>
                <button wire:click="selectDate('{{ $selectedDate }}')" class="text-gray-400 hover:text-gray-600 p-1">
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            @if ($selectedDayPosts->isEmpty())
                <p class="text-sm text-gray-400 mb-4">No posts scheduled for this day yet.</p>
                <x-ps.button wire:click="openScheduleModal">Schedule a Post for This Day</x-ps.button>
            @else
                <div class="space-y-4">
                    @foreach ($selectedDayPosts as $post)
                        @include('livewire.partials.calendar-post-item', ['post' => $post])
                    @endforeach
                </div>
            @endif
        </x-ps.card>
    @endif

    {{-- Schedule New Post modal --}}
    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-gray-900/50" wire:click="closeScheduleModal"></div>

            <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-lg p-6 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between mb-5">
                    <h3 class="font-semibold text-gray-900">Schedule New Post</h3>
                    <button wire:click="closeScheduleModal" class="text-gray-400 hover:text-gray-600 p-1">
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Step 1: choose source --}}
                @if ($modalStep === 'source')
                    <p class="text-sm text-gray-500 mb-4">Where's this post coming from?</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <button wire:click="chooseSavedPostsSource"
                            class="rounded-xl border border-gray-200 p-4 text-left hover:border-red-300 hover:bg-red-50/30 transition">
                            <span class="text-2xl">🤍</span>
                            <p class="font-semibold text-gray-800 mt-2">From Saved Posts</p>
                            <p class="text-xs text-gray-500 mt-1">Pick from posts you've already saved.</p>
                        </button>

                        <a href="{{ route('generator') }}" wire:navigate
                           class="rounded-xl border border-gray-200 p-4 text-left hover:border-red-300 hover:bg-red-50/30 transition block">
                            <span class="text-2xl">✨</span>
                            <p class="font-semibold text-gray-800 mt-2">Create New</p>
                            <p class="text-xs text-gray-500 mt-1">Generate a fresh post, then come back to schedule it.</p>
                        </a>
                    </div>
                @endif

                {{-- Step 2: pick a saved post --}}
                @if ($modalStep === 'pick_post')
                    <input type="text" wire:model.live="postSearch" placeholder="Search your saved posts..."
                        class="w-full rounded-lg border-gray-200 shadow-sm text-sm mb-3 focus:border-red-500 focus:ring-red-500">

                    <div class="space-y-2 max-h-72 overflow-y-auto">
                        @forelse ($this->pickablePosts as $post)
                            <button wire:click="pickPost({{ $post->id }})" wire:key="pick-{{ $post->id }}"
                                class="w-full text-left rounded-lg border border-gray-100 p-3 hover:border-red-300 hover:bg-red-50/30 transition">
                                <div class="flex items-center gap-2 mb-1">
                                    <x-platform-icon :platform="$post->platform" class="size-3.5 text-gray-500" />
                                    <span class="text-xs text-gray-400">{{ ucfirst($post->platform) }} · {{ $post->created_at->diffForHumans() }}</span>
                                </div>
                                <p class="text-sm text-gray-800 truncate">{{ $post->post_text }}</p>
                            </button>
                        @empty
                            <p class="text-sm text-gray-400 text-center py-6">
                                No saved posts match. <a href="{{ route('generator') }}" wire:navigate class="text-red-600 font-medium hover:underline">Generate one →</a>
                            </p>
                        @endforelse
                    </div>

                    <button wire:click="closeScheduleModal" class="text-sm text-gray-500 hover:text-gray-700 mt-4">Cancel</button>
                @endif

                {{-- Step 3: date & time --}}
                @if ($modalStep === 'pick_datetime')
                    @if ($this->selectedPost)
                        <div class="rounded-lg bg-gray-50 border border-gray-100 p-3 mb-4">
                            <div class="flex items-center gap-2 mb-1">
                                <x-platform-icon :platform="$this->selectedPost->platform" class="size-3.5 text-gray-500" />
                                <span class="text-xs text-gray-400">{{ ucfirst($this->selectedPost->platform) }}</span>
                            </div>
                            <p class="text-sm text-gray-700 truncate">{{ $this->selectedPost->post_text }}</p>
                        </div>
                    @endif

                    <label class="block text-sm font-medium text-gray-700 mb-1">Date &amp; time</label>
                    <input type="datetime-local" wire:model="scheduleDate"
                        class="w-full rounded-lg border-gray-200 shadow-sm text-sm mb-1 focus:border-red-500 focus:ring-red-500">
                    @error('scheduleDate') <p class="text-red-500 text-xs mb-2">{{ $message }}</p> @enderror

                    <p class="text-xs text-gray-400 mt-2 mb-4">
                        This schedules the post as a reminder — PostSpark doesn't auto-publish to platforms yet. You'll get it ready to copy and post manually.
                    </p>

                    <div class="flex gap-2">
                        <x-ps.button wire:click="confirmSchedule">Schedule</x-ps.button>
                        <x-ps.button variant="secondary" wire:click="backToPostList">Back</x-ps.button>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>

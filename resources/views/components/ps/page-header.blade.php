@props(['icon' => '✨', 'title', 'subtitle' => null])

<div class="flex flex-wrap items-start justify-between gap-3 mb-6">
    <div class="flex items-start gap-2">
        <span class="text-2xl leading-none">{{ $icon }}</span>
        <div>
            <h1 class="text-2xl font-bold text-gray-900">{{ $title }}</h1>
            @if ($subtitle)
                <p class="text-sm text-gray-500 mt-0.5">{{ $subtitle }}</p>
            @endif
        </div>
    </div>

    @if (isset($actions))
        <div class="flex items-center gap-3">
            {{ $actions }}
        </div>
    @endif
</div>

@props(['label', 'value', 'valueClass' => 'text-gray-900'])

<div {{ $attributes->merge(['class' => 'bg-white rounded-2xl shadow-sm border border-gray-100 p-5 flex items-center gap-4']) }}>
    <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-red-50 text-red-600">
        {{ $icon ?? '' }}
    </span>
    <div class="min-w-0">
        <p class="text-2xl font-bold {{ $valueClass }} truncate">{{ $value }}</p>
        <p class="text-xs text-gray-500">{{ $label }}</p>
    </div>
</div>

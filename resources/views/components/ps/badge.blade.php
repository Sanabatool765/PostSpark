@props(['status'])

@php
    $map = [
        'completed' => 'bg-green-50 text-green-700',
        'active' => 'bg-green-50 text-green-700',
        'failed' => 'bg-red-50 text-red-600',
        'pending' => 'bg-gray-100 text-gray-600',
        'processing' => 'bg-amber-50 text-amber-600',
    ];
    $classes = $map[$status] ?? 'bg-gray-100 text-gray-600';
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 text-xs font-semibold px-2.5 py-1 rounded-full $classes"]) }}>
    {{ ucfirst($status) }}
</span>

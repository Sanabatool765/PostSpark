@props(['variant' => 'primary', 'as' => 'button', 'type' => 'button'])

@php
    $base = 'inline-flex items-center justify-center gap-2 rounded-lg text-sm font-semibold px-4 py-2.5 transition disabled:opacity-50 whitespace-nowrap';

    $variants = [
        'primary' => 'bg-gradient-to-r from-red-600 to-pink-600 text-white shadow-sm shadow-red-600/20 hover:from-red-700 hover:to-pink-700',
        'secondary' => 'bg-white border border-gray-200 text-gray-700 hover:bg-gray-50',
        'outline' => 'bg-white border border-red-200 text-red-600 hover:bg-red-50',
    ];

    $classes = $base.' '.($variants[$variant] ?? $variants['primary']);
@endphp

@if ($as === 'a')
    <a {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif

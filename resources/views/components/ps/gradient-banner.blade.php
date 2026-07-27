@props(['padding' => 'p-6'])

<div {{ $attributes->merge(['class' => "rounded-2xl bg-gradient-to-br from-red-600 to-pink-600 text-white $padding"]) }}>
    {{ $slot }}
</div>

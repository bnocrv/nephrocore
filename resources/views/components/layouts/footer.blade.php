@props([
    'variant' => 'light',
])

@php
    $classes = $variant === 'dark'
        ? 'text-slate-400'
        : 'text-slate-500';
@endphp

<footer {{ $attributes->merge(['class' => "px-4 py-5 text-center text-xs font-medium {$classes}"]) }}>
    <span>Bruno Carvalho / Elder Gonçalves © 2026</span>
</footer>

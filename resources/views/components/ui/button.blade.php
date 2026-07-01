@props([
    'href' => null,
    'variant' => 'primary',
    'type' => 'submit',
    'size' => 'md',
    'icon' => null,
])

@php
    $classes = [
        'primary' => 'border-transparent bg-[var(--nc-primary)] text-white shadow-sm hover:bg-[var(--nc-primary-strong)]',
        'secondary' => 'border-[var(--nc-border)] bg-white text-slate-700 shadow-[var(--nc-shadow-xs)] hover:border-[var(--nc-border-strong)] hover:bg-slate-50',
        'danger' => 'border-transparent bg-red-600 text-white shadow-sm hover:bg-red-700',
        'ghost' => 'border-transparent text-slate-600 hover:bg-slate-100 hover:text-slate-950',
        'dark' => 'border-transparent bg-slate-950 text-white hover:bg-slate-800',
    ][$variant] ?? 'border-transparent bg-[var(--nc-primary)] text-white hover:bg-[var(--nc-primary-strong)]';

    $sizes = [
        'sm' => 'h-9 px-3 text-xs',
        'md' => 'h-10 px-4 text-sm',
        'lg' => 'h-11 px-5 text-sm',
        'icon' => 'size-10 p-0',
    ][$size] ?? 'h-10 px-4 text-sm';

    $base = 'nc-focus-ring nc-transition inline-flex max-w-full items-center justify-center gap-2 rounded-[var(--nc-radius-sm)] border font-semibold leading-none disabled:cursor-not-allowed disabled:opacity-60';
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => "{$base} {$sizes} {$classes}"]) }}>
        @if ($icon)<x-ui.icon :name="$icon" size="16" />@endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => "{$base} {$sizes} {$classes}"]) }}>
        @if ($icon)<x-ui.icon :name="$icon" size="16" />@endif
        {{ $slot }}
    </button>
@endif

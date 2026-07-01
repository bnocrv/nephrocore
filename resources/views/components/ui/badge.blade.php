@props(['variant' => 'neutral', 'dot' => false])

@php
    $classes = [
        'primary' => 'border-blue-200 bg-blue-50 text-blue-800',
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
        'danger' => 'border-red-200 bg-red-50 text-red-700',
        'warning' => 'border-amber-200 bg-amber-50 text-amber-700',
        'info' => 'border-sky-200 bg-sky-50 text-sky-700',
        'neutral' => 'border-slate-200 bg-slate-50 text-slate-600',
    ][$variant] ?? 'border-slate-200 bg-slate-50 text-slate-600';
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-semibold {$classes}"]) }}>
    @if ($dot)<span class="size-1.5 rounded-full bg-current"></span>@endif
    {{ $slot }}
</span>
